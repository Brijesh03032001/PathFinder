"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { Icon } from "./Icon";
import { ThemeToggle } from "./ThemeToggle";

const LINKS = [
  { href: "/maze", label: "Maze Lab" },
  { href: "/roadtrip", label: "Road Trip" },
  { href: "/tutor", label: "AI Tutor" },
  { href: "/dashboard", label: "Dashboard" },
];

export function Header() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);

  return (
    <header className="site-header">
      <div className="container">
        <Link href="/" className="brand" onClick={() => setOpen(false)}>
          <span className="brand-mark">
            <Icon name="route" />
          </span>
          PathLab
        </Link>
        <nav className={`nav${open ? " open" : ""}`} aria-label="Main">
          {LINKS.map((l) => (
            <Link
              key={l.href}
              href={l.href}
              className={pathname.startsWith(l.href) ? "active" : undefined}
              aria-current={pathname.startsWith(l.href) ? "page" : undefined}
              onClick={() => setOpen(false)}
            >
              {l.label}
            </Link>
          ))}
        </nav>
        <ThemeToggle />
        <button
          type="button"
          className="btn btn-icon menu-btn"
          aria-label="Toggle menu"
          aria-expanded={open}
          onClick={() => setOpen((v) => !v)}
        >
          <Icon name="menu" />
        </button>
      </div>
    </header>
  );
}
