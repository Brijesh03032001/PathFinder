import type { Metadata } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import { Header } from "@/components/Header";
import { THEME_INIT_SCRIPT } from "@/lib/theme";
import "./globals.css";

const geistSans = Geist({ variable: "--font-geist-sans", subsets: ["latin"] });
const geistMono = Geist_Mono({ variable: "--font-geist-mono", subsets: ["latin"] });

export const metadata: Metadata = {
  title: { default: "PathLab · Visual pathfinding lab", template: "%s · PathLab" },
  description:
    "Watch BFS, DFS, Dijkstra, A* and Greedy search mazes and the US road network. PHP microservices, Next.js and an AI tutor.",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    // The theme attribute is set by the inline script before React hydrates, so the markup is expected to differ.
    <html lang="en" className={`${geistSans.variable} ${geistMono.variable}`} data-theme="dark" suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: THEME_INIT_SCRIPT }} />
      </head>
      <body>
        <Header />
        <main className="container">{children}</main>
        <footer className="site-footer">
          <div className="container">
            <span>PathLab · PHP 8.3 microservices + Next.js</span>
            <span>Learn algorithms by watching them think.</span>
          </div>
        </footer>
      </body>
    </html>
  );
}
