# TeamFlow – WordPress Installation & Setup Guide

## Overview
TeamFlow is a comprehensive **team monitoring, time tracking, and payroll management system** for WordPress.  
The latest release (**v1.1.0**) includes **privacy-compliance tools (GDPR export/erase), REST API endpoints, improved security for AJAX uploads, cron-based screenshot cleanup, and CI + coding-standards support**.

## File Structure
```
teamflow/
├── teamflow.php                 ← main plugin bootstrap
├── uninstall.php
├── includes/
│   ├── class-teamflow-logger.php
│   ├── class-teamflow-database.php
│   ├── class-teamflow-timer.php
│   ├── class-teamflow-monitoring.php
│   ├── class-teamflow-payroll.php
│   ├── class-teamflow-ajax.php          ← AJAX handlers (now hardened)
│   ├── class-teamflow-shortcodes.php
│   ├── class-teamflow-privacy.php       ← NEW: GDPR exporter/eraser
│   └── class-teamflow-rest.php          ← NEW: REST API endpoints
├── templates/…                          ← admin / employee / shortcode views
├── assets/css / assets/js
├── .github/workflows/php.yml            ← NEW: CI (PHPCS check)
├── composer.json / phpcs.xml            ← NEW: dev-tools & coding standards
└── README.md
```

## Installation

### 1. Upload Plugin
1. Create `/wp-content/plugins/teamflow/`
2. Upload all files maintaining the directory structure above  
3. Set permissions **644 for files / 755 for directories**

### 2. Activate
1. WP-Admin → **Plugins → Activate “TeamFlow – Team Monitoring System”**
2. Activation creates DB tables, default settings, and schedules cleanup cron jobs

### 3. Roles
- **Team Manager** – manage team, payroll, monitoring, view timesheets  
- **Team Member** – track own time, view personal stats  
Assign roles in **Users → All Users → Edit → Role**

### 4. Hourly Rates
Add user-meta in profile:
```
Meta Key: teamflow_hourly_rate
Meta Value: 75.00
```

## Configuration

Open **TeamFlow → Settings** to configure:

### Screenshot Settings
- **Interval** 1-60 min
- **Quality** High / Medium / Low
- **Blur Sensitive Info** toggle (on by default for privacy)

### Session Recording
- **FPS** Ultra-low (0.5) / Low (1) / Medium (5) / High (15)
- **Session Type** Daily or Hourly

### Timer & Activity
- **Inactivity Threshold** 30-300 sec auto-pause
- **Auto-resume** toggle
- Track **keyboard**, **mouse**, **apps**, optional **URL history**

### Payroll
- **Pay Period:** Weekly / Bi-weekly / Monthly / Semi-monthly  
- **Tax Rate:** default %  
- **Auto-calculate Overtime**

### Notifications
- Low-activity alerts  
- Idle-time notifications  
- Daily summary e-mails  
- Payroll reminders

## Shortcodes
| Shortcode | Purpose |
|-----------|---------|
| `[teamflow_timer]` | Embed timer widget |
| `[teamflow_timer show_projects="yes" show_stats="yes"]` | Timer with extra UI |
| `[teamflow_stats period="week"]` | User stats (`today|week|month|year`) |
| `[teamflow_timesheet limit="10"]` | Show recent entries |
| `[teamflow_dashboard]` | Full employee dashboard |

## Admin Pages
- **Dashboard:** overview, real-time stats, activity feed  
- **Team:** members list, status, live monitoring  
- **Timesheets:** filters, CSV export, activity levels  
- **Payroll:** generate/process payroll, CSV reports  
- **Monitoring:** live screenshots, heat-maps, idle alerts  
- **Settings:** all configuration + **Privacy & Security**  
- **Debug Log:** (visible only when `WP_DEBUG` is true)

## API Surface

### AJAX (authenticated + nonce-protected)
- **Timer:** `teamflow_start_timer`, `teamflow_pause_timer`, `teamflow_stop_timer`, `teamflow_update_activity`
- **Monitoring:** `teamflow_upload_screenshot`, `teamflow_get_screenshots`
- **Data:** `teamflow_get_team_data`, `teamflow_get_user_stats`, `teamflow_get_timesheets`, `teamflow_get_payroll`
- **Payroll:** `teamflow_generate_payroll`, `teamflow_process_payroll`, `teamflow_export_payroll`

### REST API  (NEW)
All endpoints are under `…/wp-json/teamflow/v1/`
- `GET /timesheets?user_id={id}&limit={n}&offset={n}`  
  Requires `view_timesheets` or `view_own_stats` capability and WordPress auth.

### Privacy / GDPR  (NEW)
- Integrates with WP’s **Tools → Export/Erase Personal Data**
- Exports time-entries per user; respects retention policy for erasure

## Database Tables
1. `teamflow_time_entries` – time logs  
2. `teamflow_screenshots` – stored screenshot refs  
3. `teamflow_activity_logs` – keyboard/mouse/app usage  
4. `teamflow_projects` – project list  
5. `teamflow_payroll` – payroll records  
6. `teamflow_user_settings` – per-user prefs

## Security & Privacy
1. **CSRF-safe:** all AJAX routes use `check_ajax_referer('teamflow_nonce')`
2. **Role-based access:** `current_user_can()` enforced (e.g. `track_time`, `view_timesheets`)
3. **Screenshot uploads:** MIME-whitelist (PNG/JPG/WebP) via `wp_handle_upload`
4. **Prepared SQL statements** everywhere
5. **Consent-aware:** screenshot/monitoring features default OFF until configured
6. **Data export/erase:** through `TeamFlow_Privacy` for GDPR compliance
7. **Encryption in transit:** use HTTPS for admin & AJAX endpoints

## Performance
- **Cron-based cleanup:** screenshots auto-pruned after X days (default 30)
- **Indexed DB columns** on `user_id`, `start_time` for large datasets
- **Object-cache aware** where supported
- **Lazy-loaded screenshots**

## Developer Notes
- **Hooks:**  
  ```php
  add_action('teamflow_timer_started', 'my_plugin_callback');
  add_action('teamflow_payroll_processed', 'send_to_accounting');
  add_action('teamflow_log_activity', 'my_custom_activity_handler', 10, 3);
  add_filter('teamflow_calculate_payroll', 'my_payroll_calc', 10, 2);
  ```
- **Custom reports:** add templates under `templates/admin/custom-reports.php`
- **Coding standards:** run `composer install && composer cs` (requires Composer + PHPCS/WPCS)
- **CI:** GitHub Actions workflow `.github/workflows/php.yml` runs PHPCS on PRs

## Troubleshooting
- **Timer won’t start:** check JS console, confirm user has `track_time` cap  
- **Screenshot fails:** verify uploads dir perms & `upload_max_filesize`  
- **Payroll empty:** ensure hourly rate set & entries exist  
- **Activity not tracked:** confirm settings enabled and no JS blockers  

## Requirements
- **WordPress 5.0+** **PHP 7.4+** **MySQL 5.6+**  
- Works in all modern browsers (Chrome, Firefox, Safari, Edge)

## License
GPL v2 or later

## Credits
Developed following WordPress best-practice guidelines with a focus on security, privacy & performance.
