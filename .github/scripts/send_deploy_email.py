#!/usr/bin/env python3
"""Send a styled HTML deployment status email via SMTP for GitHub Actions."""

from __future__ import annotations

import argparse
import html
import os
import smtplib
import ssl
import subprocess
import sys
from datetime import datetime, timedelta, timezone
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
from email.utils import formataddr, formatdate

TO_EMAIL = "ecmascript.php@gmail.com"
CC_EMAIL = "webdevopst7@gmail.com"
LIVE_URL = "https://hub.aspiredigitalsolutions.com"

IST = timezone(timedelta(hours=5, minutes=30), name="IST")


def git_output(args: list[str]) -> str:
    """Return trimmed git command output or empty string on failure."""
    try:
        res = subprocess.run(
            ["git", *args],
            capture_output=True,
            text=True,
            timeout=10,
            check=False,
        )
        return res.stdout.strip() if res.returncode == 0 else ""
    except Exception:
        return ""


def normalize_outcome(raw: str | None) -> str:
    """Normalize a GitHub Actions step outcome value."""
    val = (raw or "").strip().lower()
    if val in {"success", "failure", "cancelled", "skipped"}:
        return val
    return "skipped"


def stage_badge(outcome: str) -> tuple[str, str, str, str]:
    """Return (label, text_color, bg_color, symbol) for a stage outcome."""
    mapping = {
        "success": ("PASSED", "#15803d", "#dcfce7", "&#10003;"),
        "failure": ("FAILED", "#b91c1c", "#fee2e2", "&#10007;"),
        "cancelled": ("CANCELLED", "#b45309", "#fef3c7", "&#9679;"),
        "skipped": ("SKIPPED", "#64748b", "#f1f5f9", "&ndash;"),
    }
    return mapping.get(outcome, mapping["skipped"])


def build_email_content(ctx: dict[str, str], stages: list[tuple[str, str]]) -> tuple[str, str, str]:
    """Build (subject, plain_text, html_body) for the deployment notification."""
    status = ctx["job_status"].lower()
    is_success = status == "success"
    is_cancelled = status == "cancelled"

    if is_success:
        badge_text = "DEPLOYMENT LIVE"
        badge_bg = "#dcfce7"
        badge_fg = "#15803d"
        accent_color = "#16a34a"
        hero_title = "Production Deployment Successful"
        hero_subtitle = (
            "New changes on <strong>main</strong> have been built, synced, "
            "and verified on cPanel production."
        )
        subject = f"[AspireHub] Live Deploy Succeeded (#{ctx['run_number']}) - {ctx['short_sha']}"
        primary_cta_label = "Open Live Portal"
        primary_cta_url = LIVE_URL
        primary_cta_bg = "#135266"
        secondary_cta_label = "View Workflow Run"
        secondary_cta_url = ctx["run_url"]
    elif is_cancelled:
        badge_text = "DEPLOYMENT CANCELLED"
        badge_bg = "#fef3c7"
        badge_fg = "#b45309"
        accent_color = "#d97706"
        hero_title = "Production Deployment Cancelled"
        hero_subtitle = (
            "The deployment workflow on <strong>main</strong> was cancelled "
            "before completion."
        )
        subject = f"[AspireHub] Deploy Cancelled (#{ctx['run_number']}) - {ctx['short_sha']}"
        primary_cta_label = "Inspect Workflow Run"
        primary_cta_url = ctx["run_url"]
        primary_cta_bg = "#b45309"
        secondary_cta_label = "View Commit"
        secondary_cta_url = ctx["commit_url"]
    else:
        badge_text = "DEPLOYMENT FAILED"
        badge_bg = "#fee2e2"
        badge_fg = "#b91c1c"
        accent_color = "#dc2626"
        hero_title = "Production Deployment Failed"
        hero_subtitle = (
            "One or more pipeline stages failed during the <strong>main</strong> "
            "branch deployment. Please inspect the workflow logs."
        )
        subject = f"[AspireHub] Deploy FAILED (#{ctx['run_number']}) - {ctx['short_sha']}"
        primary_cta_label = "Inspect Error Logs"
        primary_cta_url = ctx["run_url"]
        primary_cta_bg = "#dc2626"
        secondary_cta_label = "View Commit"
        secondary_cta_url = ctx["commit_url"]

    failed_stages = [name for name, outcome in stages if outcome == "failure"]
    failed_banner_html = ""
    if failed_stages:
        failed_list = ", ".join(html.escape(s) for s in failed_stages)
        failed_banner_html = f"""
        <tr>
          <td style="padding: 0 32px 20px 32px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;border-radius:10px;">
              <tr>
                <td style="padding:14px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;line-height:1.5;color:#991b1b;">
                  <strong style="display:block;margin-bottom:2px;color:#7f1d1d;">Failed Stage Detected</strong>
                  Pipeline stopped at: <strong>{failed_list}</strong>
                </td>
              </tr>
            </table>
          </td>
        </tr>"""

    stage_rows_html = []
    for index, (stage_name, raw_outcome) in enumerate(stages):
        outcome = normalize_outcome(raw_outcome)
        label, fg, bg, symbol = stage_badge(outcome)
        border_bottom = "1px solid #eef2f6" if index < len(stages) - 1 else "none"
        stage_rows_html.append(
            f"""
            <tr>
              <td style="padding:11px 16px;border-bottom:{border_bottom};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;font-weight:500;">
                <span style="display:inline-block;width:18px;color:{fg};font-weight:700;">{symbol}</span>
                {html.escape(stage_name)}
              </td>
              <td align="right" style="padding:11px 16px;border-bottom:{border_bottom};">
                <span style="display:inline-block;padding:3px 10px;border-radius:999px;background-color:{bg};color:{fg};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:0.4px;">
                  {label}
                </span>
              </td>
            </tr>"""
        )

    e_repo = html.escape(ctx["repo"])
    e_branch = html.escape(ctx["branch"])
    e_sha = html.escape(ctx["short_sha"])
    e_msg = html.escape(ctx["commit_subject"])
    e_actor = html.escape(ctx["actor"])
    e_run = html.escape(ctx["run_number"])
    e_time = html.escape(ctx["timestamp_ist"])

    file_word = "file" if ctx["files_changed"] == "1" else "files"
    files_block_html = f"""
        <tr>
          <td style="padding: 0 32px 24px 32px;">
            <p style="margin:0 0 10px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748b;">
              Latest Commit Summary
            </p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
              <tr>
                <td style="padding:14px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                  <div style="font-size:14px;font-weight:600;color:#0f172a;margin-bottom:10px;line-height:1.4;">
                    {e_msg}
                  </div>
                  <div>
                    <span style="display:inline-block;padding:4px 10px;margin-right:6px;border-radius:999px;background-color:#dcfce7;color:#15803d;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12px;font-weight:700;">
                      +{html.escape(ctx['lines_added'])} lines added
                    </span>
                    <span style="display:inline-block;padding:4px 10px;margin-right:6px;border-radius:999px;background-color:#fee2e2;color:#b91c1c;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12px;font-weight:700;">
                      -{html.escape(ctx['lines_removed'])} lines removed
                    </span>
                    <span style="display:inline-block;padding:4px 10px;border-radius:999px;background-color:#e2e8f0;color:#475569;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:600;">
                      {html.escape(ctx['files_changed'])} {file_word} changed
                    </span>
                  </div>
                </td>
              </tr>
            </table>
          </td>
        </tr>"""

    html_body = f"""<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{html.escape(subject)}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;-webkit-font-smoothing:antialiased;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 10px 25px rgba(15,23,42,0.06);">

          <!-- Top Status Accent Bar -->
          <tr>
            <td style="height:5px;background-color:{accent_color};font-size:0;line-height:0;">&nbsp;</td>
          </tr>

          <!-- Brand Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#135266 0%,#0e3f4e 100%);background-color:#135266;padding:24px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                    <div style="font-size:11px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:#99f6e4;margin-bottom:4px;">
                      Aspire Digital Solutions
                    </div>
                    <div style="font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.2px;">
                      AspireHub CI/CD Pipeline
                    </div>
                  </td>
                  <td align="right" valign="middle">
                    <span style="display:inline-block;padding:6px 12px;border-radius:999px;background-color:{badge_bg};color:{badge_fg};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:11px;font-weight:800;letter-spacing:0.6px;">
                      {badge_text}
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Hero Message -->
          <tr>
            <td style="padding:28px 32px 20px 32px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
              <h1 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;font-weight:700;color:#0f172a;">
                {hero_title}
              </h1>
              <p style="margin:0;font-size:14px;line-height:1.6;color:#475569;">
                {hero_subtitle}
              </p>
            </td>
          </tr>

          {failed_banner_html}

          <!-- Deployment Metadata Card -->
          <tr>
            <td style="padding:0 32px 24px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                <tr>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#64748b;width:34%;">
                    Environment
                  </td>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;font-weight:600;">
                    Production &middot; <a href="{LIVE_URL}" style="color:#135266;text-decoration:none;">hub.aspiredigitalsolutions.com</a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#64748b;">
                    Repository &amp; Branch
                  </td>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;font-weight:600;">
                    {e_repo} &nbsp;
                    <span style="display:inline-block;padding:2px 8px;border-radius:6px;background-color:#e0f2fe;color:#0369a1;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12px;">{e_branch}</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#64748b;">
                    Commit
                  </td>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;">
                    <a href="{html.escape(ctx['commit_url'])}" style="display:inline-block;padding:2px 7px;border-radius:6px;background-color:#e2e8f0;color:#0f172a;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12px;font-weight:700;text-decoration:none;">{e_sha}</a>
                    <span style="display:block;margin-top:5px;color:#334155;font-weight:500;">{e_msg}</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#64748b;">
                    Triggered By
                  </td>
                  <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;font-weight:600;">
                    {e_actor} &nbsp;&middot;&nbsp; <span style="color:#64748b;font-weight:500;">Run #{e_run}</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#64748b;">
                    Deployed At (IST)
                  </td>
                  <td style="padding:12px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:13px;color:#0f172a;font-weight:600;">
                    {e_time}
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Pipeline Stages Breakdown -->
          <tr>
            <td style="padding:0 32px 24px 32px;">
              <p style="margin:0 0 10px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748b;">
                Pipeline Stages
              </p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                {"".join(stage_rows_html)}
              </table>
            </td>
          </tr>

          {files_block_html}

          <!-- Action Buttons -->
          <tr>
            <td style="padding:4px 32px 32px 32px;">
              <table role="presentation" cellspacing="0" cellpadding="0">
                <tr>
                  <td style="border-radius:10px;background-color:{primary_cta_bg};">
                    <a href="{html.escape(primary_cta_url)}" style="display:inline-block;padding:12px 22px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">
                      {primary_cta_label} &rarr;
                    </a>
                  </td>
                  <td style="width:12px;">&nbsp;</td>
                  <td style="border-radius:10px;border:1px solid #cbd5e1;background-color:#ffffff;">
                    <a href="{html.escape(secondary_cta_url)}" style="display:inline-block;padding:11px 18px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:14px;font-weight:600;color:#0f172a;text-decoration:none;border-radius:10px;">
                      {secondary_cta_label}
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 32px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#64748b;">
              Automated deployment alert from <strong>GitHub Actions</strong> &middot; AspireHub Production.<br>
              Sent to {html.escape(TO_EMAIL)} (CC: {html.escape(CC_EMAIL)}).
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>"""

    stage_lines = "\n".join(
        f"  - {name}: {normalize_outcome(outcome).upper()}" for name, outcome in stages
    )
    plain_text = (
        f"{hero_title}\n"
        f"{'=' * len(hero_title)}\n\n"
        f"Status      : {badge_text}\n"
        f"Environment : Production ({LIVE_URL})\n"
        f"Repository  : {ctx['repo']} ({ctx['branch']})\n"
        f"Commit      : {ctx['short_sha']} - {ctx['commit_subject']}\n"
        f"Changes     : +{ctx['lines_added']} lines added, -{ctx['lines_removed']} lines removed ({ctx['files_changed']} {file_word})\n"
        f"Triggered By: {ctx['actor']} (Run #{ctx['run_number']})\n"
        f"Timestamp   : {ctx['timestamp_ist']}\n\n"
        f"Pipeline Stages:\n{stage_lines}\n\n"
        f"Workflow Logs: {ctx['run_url']}\n"
        f"Commit URL   : {ctx['commit_url']}\n"
    )

    return subject, plain_text, html_body


def collect_commit_stats() -> tuple[int, int, int]:
    """Return (lines_added, lines_removed, files_changed) for the HEAD commit."""
    numstat = git_output(["show", "--first-parent", "--numstat", "--format=", "HEAD"])
    added = 0
    removed = 0
    files = 0
    for line in numstat.splitlines():
        parts = line.split("\t")
        if len(parts) < 3:
            continue
        files += 1
        if parts[0].isdigit():
            added += int(parts[0])
        if parts[1].isdigit():
            removed += int(parts[1])
    return added, removed, files


def collect_context() -> tuple[dict[str, str], list[tuple[str, str]]]:
    """Gather GitHub Actions and git metadata for the notification."""
    repo = os.environ.get("GITHUB_REPOSITORY") or "aspirepankaj/aspirehub"
    sha = os.environ.get("GITHUB_SHA") or git_output(["rev-parse", "HEAD"]) or "unknown"
    short_sha = sha[:7] if sha != "unknown" else "unknown"
    branch = os.environ.get("GITHUB_REF_NAME") or "main"
    run_id = os.environ.get("GITHUB_RUN_ID") or "0"
    run_number = os.environ.get("GITHUB_RUN_NUMBER") or "1"
    actor = os.environ.get("GITHUB_ACTOR") or "github-actions"

    commit_msg = (os.environ.get("COMMIT_MESSAGE") or "").strip()
    if not commit_msg:
        commit_msg = git_output(["log", "-1", "--pretty=%s"]) or "Manual workflow dispatch"
    commit_subject = commit_msg.splitlines()[0].strip()

    lines_added, lines_removed, files_changed = collect_commit_stats()

    now_ist = datetime.now(IST).strftime("%d %b %Y, %I:%M %p IST")

    ctx = {
        "job_status": os.environ.get("JOB_STATUS") or "success",
        "repo": repo,
        "branch": branch,
        "sha": sha,
        "short_sha": short_sha,
        "commit_subject": commit_subject,
        "actor": actor,
        "run_id": run_id,
        "run_number": run_number,
        "run_url": f"https://github.com/{repo}/actions/runs/{run_id}",
        "commit_url": f"https://github.com/{repo}/commit/{sha}",
        "timestamp_ist": now_ist,
        "lines_added": str(lines_added),
        "lines_removed": str(lines_removed),
        "files_changed": str(files_changed),
    }

    stages = [
        ("Setup PHP 8.4 & Checkout", os.environ.get("STAGE_PHP", "skipped")),
        ("Composer Install (Production)", os.environ.get("STAGE_COMPOSER", "skipped")),
        ("Node.js & Vite Asset Build", os.environ.get("STAGE_BUILD", "skipped")),
        ("Sync Files to cPanel (rsync)", os.environ.get("STAGE_SYNC", "skipped")),
        ("Laravel Migrate & Cache Refresh", os.environ.get("STAGE_ARTISAN", "skipped")),
    ]
    return ctx, stages


def send_smtp_email(subject: str, plain_text: str, html_body: str) -> None:
    """Deliver the multipart email over SMTP using environment credentials."""
    host = (os.environ.get("MAIL_HOST") or "smtp.gmail.com").strip()
    port_raw = (os.environ.get("MAIL_PORT") or "587").strip()
    username = (os.environ.get("MAIL_USERNAME") or "").strip()
    password = os.environ.get("MAIL_PASSWORD") or ""
    from_name = (os.environ.get("MAIL_FROM_NAME") or "AspireHub CI/CD").strip()
    from_address = (os.environ.get("MAIL_FROM_ADDRESS") or username).strip()

    if not username or not password:
        print(
            "::warning::MAIL_USERNAME or MAIL_PASSWORD secret is not configured. "
            "Skipping deployment email notification."
        )
        return

    port = int(port_raw)

    msg = MIMEMultipart("alternative")
    msg["Subject"] = subject
    msg["From"] = formataddr((from_name, from_address))
    msg["To"] = TO_EMAIL
    msg["Cc"] = CC_EMAIL
    msg["Date"] = formatdate(localtime=True)
    msg.attach(MIMEText(plain_text, "plain", "utf-8"))
    msg.attach(MIMEText(html_body, "html", "utf-8"))

    recipients = [TO_EMAIL, CC_EMAIL]
    ssl_context = ssl.create_default_context()

    if port == 465:
        with smtplib.SMTP_SSL(host, port, timeout=30, context=ssl_context) as server:
            server.login(username, password)
            server.send_message(msg, from_addr=from_address, to_addrs=recipients)
    else:
        with smtplib.SMTP(host, port, timeout=30) as server:
            server.ehlo()
            server.starttls(context=ssl_context)
            server.ehlo()
            server.login(username, password)
            server.send_message(msg, from_addr=from_address, to_addrs=recipients)

    print(f"Deployment email sent via {host}:{port} to {TO_EMAIL} (CC: {CC_EMAIL}).")


def main() -> int:
    parser = argparse.ArgumentParser(description="Send deployment notification email.")
    parser.add_argument(
        "--preview",
        metavar="FILE",
        help="Write rendered HTML preview to FILE instead of sending SMTP mail.",
    )
    args = parser.parse_args()

    ctx, stages = collect_context()
    subject, plain_text, html_body = build_email_content(ctx, stages)

    if args.preview:
        with open(args.preview, "w", encoding="utf-8") as fh:
            fh.write(html_body)
        print(f"Preview written to {args.preview} | Subject: {subject}")
        return 0

    send_smtp_email(subject, plain_text, html_body)
    return 0


if __name__ == "__main__":
    sys.exit(main())
