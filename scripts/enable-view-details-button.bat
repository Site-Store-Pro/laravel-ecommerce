@echo off
setlocal

REM ============================================================================
REM Enable "View Details" Button Batch Script
REM Automatically enables the "View Details" button on every product that does
REM not have multiple attributes/options assigned (i.e. shows "Buy Now").
REM
REM Usage:
REM   scripts\enable-view-details-button.bat              (apply changes)
REM   scripts\enable-view-details-button.bat --dry-run    (preview only)
REM   scripts\enable-view-details-button.bat --active-only
REM   scripts\enable-view-details-button.bat --disable-with-options
REM ============================================================================

pushd "%~dp0\.."
php artisan products:enable-view-details %*
set EXIT_CODE=%ERRORLEVEL%
popd

exit /b %EXIT_CODE%
