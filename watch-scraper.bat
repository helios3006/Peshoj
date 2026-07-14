@echo off
docker logs -f price-comparison-scraper | findstr /C:"ERROR" /C:"Scrape cycle starting" /C:"DB write complete" /C:"All categories done" /C:"Sleeping"

