@echo off
REM Wrapper for Windows Task Scheduler. Runs the SLA escalation job hourly.
C:\xampp\php\php.exe "C:\xampp\htdocs\Procurement Management System\app\scripts\escalate.php" >> "C:\xampp\htdocs\Procurement Management System\app\storage\logs\escalate.log" 2>&1
