"""DAG ETL modul Perencanaan (DWH Aceh).

Alur: db_perencanaan -> raw_data -> staging_area -> dwh -> gate validasi.

Pola koneksi mengikuti DAG SDA: dua koneksi Airflow terpisah, satu untuk
sumber operasional dan satu untuk Aiven DWH. Nama koneksi bisa dioverride
lewat environment tanpa mengubah kode:

    PERENCANAAN_SRC_CONN   default: db_perencanaan   (MySQL sumber)
    PERENCANAAN_DWH_CONN   default: dwh_aiven        (MySQL Aiven DWH)
    PERENCANAAN_SQL_DIR    default: <repo>/database/sql/perencanaan

Transform TIDAK ditulis ulang di Python. DAG menjalankan file SQL yang sama
dengan `php artisan perencanaan:etl`, jadi aturan normalisasi hanya ada di
satu tempat (database/sql/perencanaan/*.sql).
"""

from __future__ import annotations

import os
import re
from datetime import datetime, timedelta
from pathlib import Path

from airflow import DAG
from airflow.exceptions import AirflowException
from airflow.providers.mysql.hooks.mysql import MySqlHook
from airflow.operators.python import PythonOperator

SRC_CONN = os.getenv("PERENCANAAN_SRC_CONN", "db_perencanaan")
DWH_CONN = os.getenv("PERENCANAAN_DWH_CONN", "dwh_aiven")

SQL_DIR = Path(
    os.getenv(
        "PERENCANAAN_SQL_DIR",
        str(Path(__file__).resolve().parent.parent / "database" / "sql" / "perencanaan"),
    )
)

RAW_SCHEMA = "raw_data"
STAGING_SCHEMA = "staging_area"

# Tabel sumber -> tabel raw tujuan. Kolom yang tidak ada di sumber dilewati
# otomatis (lihat _column_intersection), kolom metadata diisi dari DAG.
SOURCE_TABLES = {
    "master_skpa": "raw_perencanaan_skpa",
    "tb_program": "raw_perencanaan_program",
    "tb_kegiatan": "raw_perencanaan_kegiatan",
    "tb_target": "raw_perencanaan_target",
    "tb_realisasi": "raw_perencanaan_realisasi",
    "tb_evaluasi_pembangunan": "raw_perencanaan_evaluasi",
}

METADATA_COLUMNS = {
    "sumber_database": "db_perencanaan",
    "waktu_ekstraksi": None,  # diisi NOW() oleh MySQL
}

DEFAULT_ARGS = {
    "owner": "dwh-perencanaan",
    "depends_on_past": False,
    "retries": 2,
    "retry_delay": timedelta(minutes=5),
    "email_on_failure": False,
}


def _split_sql(content: str) -> list[str]:
    """Pisahkan file SQL pada baris penanda `-- @@`."""
    statements = [s.strip().rstrip(";").strip() for s in re.split(r"(?m)^\s*--\s*@@\s*$", content)]
    return [s for s in statements if s]


def _run_sql_file(filename: str) -> int:
    sql_path = SQL_DIR / filename
    if not sql_path.is_file():
        raise AirflowException(f"File SQL tidak ditemukan: {sql_path}")

    statements = _split_sql(sql_path.read_text(encoding="utf-8"))
    hook = MySqlHook(mysql_conn_id=DWH_CONN)
    conn = hook.get_conn()
    try:
        with conn.cursor() as cursor:
            # Tabel DWH memakai utf8mb4_0900_ai_ci; REGEXP_REPLACE() mengikuti
            # collation koneksi. Samakan agar COALESCE/UNION tidak error 1267.
            cursor.execute("SET SESSION collation_connection = 'utf8mb4_0900_ai_ci'")
            for statement in statements:
                cursor.execute(statement)
        conn.commit()
    finally:
        conn.close()

    return len(statements)


def _table_columns(conn, schema: str, table: str) -> list[str]:
    with conn.cursor() as cursor:
        cursor.execute(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS "
            "WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s ORDER BY ORDINAL_POSITION",
            (schema, table),
        )
        return [row[0] for row in cursor.fetchall()]


def extract_source_tables(**_context) -> dict[str, int]:
    """Salin tabel sumber ke raw_data (full extract, idempoten)."""
    src_hook = MySqlHook(mysql_conn_id=SRC_CONN)
    src_conn = src_hook.get_conn()
    dwh_conn = MySqlHook(mysql_conn_id=DWH_CONN).get_conn()
    counts: dict[str, int] = {}

    try:
        source_schema = src_hook.get_connection(SRC_CONN).schema
        if not source_schema:
            raise AirflowException(f"Airflow connection '{SRC_CONN}' belum punya schema/database")
        for source_table, raw_table in SOURCE_TABLES.items():
            source_columns = _table_columns(src_conn, source_schema, source_table)
            raw_columns = _table_columns(dwh_conn, RAW_SCHEMA, raw_table)
            shared = [c for c in raw_columns if c in source_columns and c not in METADATA_COLUMNS]

            if not shared:
                raise AirflowException(
                    f"Tidak ada kolom yang cocok antara {source_schema}.{source_table} "
                    f"dan {RAW_SCHEMA}.{raw_table}"
                )

            quoted = ", ".join(f"`{c}`" for c in shared)
            select_extra = ", ".join(
                "NOW()" if c == "waktu_ekstraksi" else "%s"
                for c in METADATA_COLUMNS
                if c in raw_columns
            )
            params = [v for c, v in METADATA_COLUMNS.items() if c in raw_columns and v is not None]

            with src_conn.cursor() as src_cursor:
                src_cursor.execute(f"SELECT {quoted} FROM `{source_table}`")
                rows = src_cursor.fetchall()

            if not rows:
                counts[raw_table] = 0
                continue

            with dwh_conn.cursor() as dwh_cursor:
                dwh_cursor.execute(f"DELETE FROM `{RAW_SCHEMA}`.`{raw_table}`")
                dwh_cursor.executemany(
                    f"INSERT INTO `{RAW_SCHEMA}`.`{raw_table}` ({quoted}, "
                    f"{', '.join(f'`{c}`' for c in METADATA_COLUMNS if c in raw_columns)}) "
                    f"VALUES ({', '.join(['%s'] * len(shared))}, {select_extra})",
                    [(*row, *params) for row in rows],
                )
            counts[raw_table] = len(rows)

        dwh_conn.commit()
    finally:
        src_conn.close()
        dwh_conn.close()

    return counts


def validate(**_context) -> None:
    """Gate validasi: FAIL = pipeline berhenti, data DWH tidak dipakai aplikasi."""
    statements = _split_sql((SQL_DIR / "30_validate.sql").read_text(encoding="utf-8"))
    hook = MySqlHook(mysql_conn_id=DWH_CONN)
    conn = hook.get_conn()

    try:
        with conn.cursor() as cursor:
            cursor.execute("SET SESSION collation_connection = 'utf8mb4_0900_ai_ci'")
            cursor.execute("\nUNION ALL\n".join(statements))
            rows = cursor.fetchall()
    finally:
        conn.close()

    failures = []
    report = []
    for check_name, value, expected, status in rows:
        report.append(f"{status:4} {check_name}: {value} (harapan {expected})")
        if str(status).upper() != "PASS":
            failures.append(check_name)

    print("\n".join(report))

    if failures:
        raise AirflowException("Gate gagal: " + ", ".join(failures))


with DAG(
    dag_id="perencanaan_dwh",
    description="ETL Perencanaan: db_perencanaan -> raw_data -> staging_area -> dwh",
    default_args=DEFAULT_ARGS,
    start_date=datetime(2026, 1, 1),
    schedule="0 2 * * *",
    catchup=False,
    max_active_runs=1,
    tags=["dwh", "perencanaan"],
) as dag:

    extract = PythonOperator(
        task_id="extract_source_tables",
        python_callable=extract_source_tables,
    )

    load_reference = PythonOperator(
        task_id="load_reference",
        python_callable=_run_sql_file,
        op_kwargs={"filename": "00_ref.sql"},
    )

    transform_staging = PythonOperator(
        task_id="transform_staging",
        python_callable=_run_sql_file,
        op_kwargs={"filename": "10_staging.sql"},
    )

    load_dwh = PythonOperator(
        task_id="load_dwh",
        python_callable=_run_sql_file,
        op_kwargs={"filename": "20_dwh.sql"},
    )

    validate_gate = PythonOperator(
        task_id="validate_gate",
        python_callable=validate,
    )

    extract >> load_reference >> transform_staging >> load_dwh >> validate_gate
