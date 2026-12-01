"""Nạp schema và dữ liệu mẫu vào MySQL / TiDB Cloud dựa trên tệp .env."""
from pathlib import Path
import pymysql


def load_env(env_path: Path) -> dict[str, str]:
    env: dict[str, str] = {}
    if not env_path.exists():
        return env
    for line in env_path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        env[k.strip()] = v.strip()
    return env


def run_sql_file(cursor, path: Path) -> None:
    sql = path.read_text(encoding="utf-8")
    for stmt in [s.strip() for s in sql.split(";") if s.strip()]:
        cursor.execute(stmt)


def main() -> None:
    root = Path(__file__).resolve().parent.parent
    env = load_env(root / ".env")
    ssl_opt = {"ssl": {}} if env.get("DB_SSL", "false").lower() == "true" else None

    conn = pymysql.connect(
        host=env.get("DB_HOST", "127.0.0.1"),
        port=int(env.get("DB_PORT", "3306")),
        user=env.get("DB_USER", "root"),
        password=env.get("DB_PASS", ""),
        database="sys" if ssl_opt else None,
        ssl=ssl_opt,
        autocommit=True,
    )
    with conn.cursor() as cur:
        run_sql_file(cur, root / "database" / "migrations" / "001_init_schema.sql")
        run_sql_file(cur, root / "database" / "seed" / "001_seed_sample.sql")
        cur.execute("SELECT COUNT(*) FROM tom_tat_tai_lieu.documents")
        doc_count = cur.fetchone()[0]
        cur.execute("SELECT COUNT(*) FROM tom_tat_tai_lieu.summaries")
        sum_count = cur.fetchone()[0]
        print(f"Seed hoàn tất: {doc_count} tài liệu, {sum_count} bản tóm tắt.")
    conn.close()


if __name__ == "__main__":
    main()
