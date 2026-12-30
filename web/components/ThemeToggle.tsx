"use client";

import { setTheme, useTheme } from "@/lib/theme";
import { Icon } from "./Icon";

export function ThemeToggle() {
  const theme = useTheme();
  const next = theme === "dark" ? "light" : "dark";
  return (
    <button
      type="button"
      className="theme-toggle"
      onClick={() => setTheme(next)}
      aria-label={`Switch to ${next} theme`}
      title={`Switch to ${next} theme`}
    >
      <span className="knob">
        <span className="sun">
          <Icon name="sun" />
        </span>
        <span className="moon">
          <Icon name="moon" />
        </span>
      </span>
    </button>
  );
}
