@echo off
setlocal

REM ============================================================================
REM Enable "Quick Shop" Button Batch Script
REM Automatically enables the "Quick Shop" modal button on all products
REM regardless of variants, attributes, or option settings.
REM
REM Usage:
REM   scripts\enable-quick-shop-button.bat              (apply changes)
REM   scripts\enable-quick-shop-button.bat --dry-run    (preview only)
REM   scripts\enable-quick-shop-button.bat --active-only
REM ============================================================================

pushd "%~dp0\.."
php artisan products:enable-quick-shop %*
set EXIT_CODE=%ERRORLEVEL%
popd

exit /b %EXIT_CODE%
