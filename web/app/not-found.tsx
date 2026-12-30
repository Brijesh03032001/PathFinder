import Link from "next/link";

export default function NotFound() {
  return (
    <div className="page empty">
      <h1>Dead end</h1>
      <p style={{ margin: "10px 0 22px" }}>No path leads to this page.</p>
      <Link href="/" className="btn btn-primary">
        Back to start
      </Link>
    </div>
  );
}
