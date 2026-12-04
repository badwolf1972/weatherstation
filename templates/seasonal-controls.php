<div id="ws-report-seasonal-controls" hidden>

    <div class="ws-report-date-controls">

        <button type="button"
                id="ws-seasonal-previous"
                aria-label="Previous season">
            &#8249;
        </button>

        <label for="ws-seasonal-year">
            Start year
        </label>

        <input type="number"
               id="ws-seasonal-year"
               min="1970"
               max="9998"
               step="1">

        <label for="ws-seasonal-season">
            Season
        </label>

        <select id="ws-seasonal-season">
            <option value="spring">Spring</option>
            <option value="summer">Summer</option>
            <option value="autumn">Autumn</option>
            <option value="winter">Winter</option>
        </select>

        <button type="button"
                id="ws-seasonal-next"
                aria-label="Next season">
            &#8250;
        </button>

        <button type="button"
                id="ws-seasonal-current">
            Current season
        </button>

        <button type="button"
                id="ws-seasonal-load">
            Load report
        </button>

    </div>

    <p id="ws-seasonal-status"
       role="status"
       aria-live="polite">
        Select a season to view its weather report.
    </p>

</div>
