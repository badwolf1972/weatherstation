(function () {
    'use strict';

    const views = {
        daily: {
            tab: 'ws-report-tab-daily',
            controls: 'ws-report-daily-controls',
            view: 'ws-report-daily-view'
        },

        monthly: {
            tab: 'ws-report-tab-monthly',
            controls: 'ws-report-monthly-controls',
            view: 'ws-report-monthly-view'
        },

        seasonal: {
            tab: 'ws-report-tab-seasonal',
            controls: 'ws-report-seasonal-controls',
            view: 'ws-report-seasonal-view'
        },

        annual: {
            tab: 'ws-report-tab-annual',
            controls: 'ws-report-annual-controls',
            view: 'ws-report-annual-view'
        }
    };

    let activeReport = 'daily';
    let initialised = false;

    function selectReport(type, options = {}) {

        if (!views[type]) {
            return;
        }

        Object.entries(views).forEach(([name, ids]) => {

            const selected = name === type;

            const tab = document.getElementById(ids.tab);

            tab.classList.toggle('active', selected);

            tab.setAttribute(
                'aria-pressed',
                String(selected)
            );

            document.getElementById(
                ids.controls
            ).hidden = !selected;

            document.getElementById(
                ids.view
            ).hidden = !selected;
        });

        activeReport = type;

        document.dispatchEvent(
            new CustomEvent(
                'weatherstation:' + type + '-report',
                {
                    detail: options
                }
            )
        );
    }

    function initNavigation() {

        if (
            initialised ||
            !document.getElementById('ws-reports')
        ) {
            return;
        }

        initialised = true;

        Object.entries(views).forEach(([type, ids]) => {

            document.getElementById(ids.tab)
                .addEventListener('click', () => {

                    if (activeReport !== type) {
                        selectReport(type);
                    }
                });
        });
    }

    window.WeatherStationReportNavigation = Object.freeze({

        selectReport,

        getActiveReport() {
            return activeReport;
        }
    });

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initNavigation
        );

    } else {

        initNavigation();
    }

})();
