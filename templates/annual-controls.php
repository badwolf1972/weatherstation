<div id="ws-report-annual-controls" hidden>

    <div class="ws-report-date-controls">

        <button type="button"
                id="ws-annual-previous"
                aria-label="Previous year">
            &#8249;
        </button>

        <label for="ws-annual-year">
            Year
        </label>

        <input type="number"
               id="ws-annual-year"
               min="1970"
               max="9998"
               step="1">

        <button type="button"
                id="ws-annual-next"
                aria-label="Next year">
            &#8250;
        </button>

        <button type="button"
                id="ws-annual-current">
            Current year
        </button>

        <button type="button"
                id="ws-annual-load">
            Load report
        </button>

    </div>

    <p id="ws-annual-status"
       role="status"
       aria-live="polite">
        Select a year to view its weather report.
    </p>

</div>
