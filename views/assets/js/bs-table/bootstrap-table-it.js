/**
 * Bootstrap Table Italian translation
 * Author: Davide Renzi<davide.renzi@gmail.com>
 * Author: Davide Borsatto <davide.borsatto@gmail.com>
 * Author: Alessio Felicioni <alessio.felicioni@gmail.com>
 */

$.fn.bootstrapTable.locales["it-IT"] = $.fn.bootstrapTable.locales["it"] = {
    formatAddLevel: function formatAddLevel() {
        return "Add Level";
    },
    formatAdvancedCloseButton: function formatAdvancedCloseButton() {
        return "Chiudi";
    },
    formatAdvancedSearch: function formatAdvancedSearch() {
        return "Filtri avanzati";
    },
    formatAllRows: function formatAllRows() {
        return "Tutto";
    },
    formatAutoRefresh: function formatAutoRefresh() {
        return "Auto Aggiornamento";
    },
    formatCancel: function formatCancel() {
        return "Cancel";
    },
    formatClearSearch: function formatClearSearch() {
        return "Pulisci filtri";
    },
    formatColumn: function formatColumn() {
        return "Column";
    },
    formatColumns: function formatColumns() {
        return "Colonne";
    },
    formatColumnsToggleAll: function formatColumnsToggleAll() {
        return "Mostra tutte";
    },
    formatCopyRows: function formatCopyRows() {
        return "Copy Rows";
    },
    formatDeleteLevel: function formatDeleteLevel() {
        return "Delete Level";
    },
    formatDetailPagination: function formatDetailPagination(totalRows) {
        return "Mostrando ".concat(totalRows, " elementi");
    },
    formatDuplicateAlertDescription: function formatDuplicateAlertDescription() {
        return "Please remove or change any duplicate column.";
    },
    formatDuplicateAlertTitle: function formatDuplicateAlertTitle() {
        return "Duplicate(s) detected!";
    },
    formatExport: function formatExport() {
        return "Esporta dati";
    },
    formatFilterControlSwitch: function formatFilterControlSwitch() {
        return "Hide/Show controls";
    },
    formatFilterControlSwitchHide: function formatFilterControlSwitchHide() {
        return "Hide controls";
    },
    formatFilterControlSwitchShow: function formatFilterControlSwitchShow() {
        return "Show controls";
    },
    formatFullscreen: function formatFullscreen() {
        return "Schermo intero";
    },
    formatJumpTo: function formatJumpTo() {
        return "VAI";
    },
    formatLoadingMessage: function formatLoadingMessage() {
        return "Caricamento in corso";
    },
    formatMultipleSort: function formatMultipleSort() {
        return "Multiple Sort";
    },
    formatNoMatches: function formatNoMatches() {
        return "Nessun elemento trovato";
    },
    formatOrder: function formatOrder() {
        return "Order";
    },
    formatPaginationSwitch: function formatPaginationSwitch() {
        return "Nascondi/Mostra paginazione";
    },
    formatPaginationSwitchDown: function formatPaginationSwitchDown() {
        return "Mostra paginazione";
    },
    formatPaginationSwitchUp: function formatPaginationSwitchUp() {
        return "Nascondi paginazione";
    },
    formatPrint: function formatPrint() {
        return "Print";
    },
    formatRecordsPerPage: function formatRecordsPerPage(pageNumber) {
        return "".concat(pageNumber, " elementi per pagina");
    },
    formatRefresh: function formatRefresh() {
        return "Aggiorna";
    },
    formatSRPaginationNextText: function formatSRPaginationNextText() {
        return "pagina successiva";
    },
    formatSRPaginationPageText: function formatSRPaginationPageText(page) {
        return "alla pagina ".concat(page);
    },
    formatSRPaginationPreText: function formatSRPaginationPreText() {
        return "pagina precedente";
    },
    formatSearch: function formatSearch() {
        return "Cerca";
    },
    formatShowingRows: function formatShowingRows(pageFrom, pageTo, totalRows, totalNotFiltered) {
        if (totalNotFiltered !== undefined && totalNotFiltered > 0 && totalNotFiltered > totalRows) {
            return "Visualizzazione da ".concat(pageFrom, " a ").concat(pageTo, " di ").concat(totalRows, " elementi (filtrati da ").concat(totalNotFiltered, " elementi totali)");
        }
        return "Visualizzazione da ".concat(pageFrom, " a ").concat(pageTo, " di ").concat(totalRows, " elementi");
    },
    formatSort: function formatSort() {
        return "Sort";
    },
    formatSortBy: function formatSortBy() {
        return "Sort by";
    },
    formatSortOrders: function formatSortOrders() {
        return {
            asc: "Ascending",
            desc: "Descending",
        };
    },
    formatThenBy: function formatThenBy() {
        return "Then by";
    },
    formatToggleCustomViewOff: function formatToggleCustomViewOff() {
        return "Hide custom view";
    },
    formatToggleCustomViewOn: function formatToggleCustomViewOn() {
        return "Show custom view";
    },
    formatToggleOff: function formatToggleOff() {
        return "Nascondi visuale a scheda";
    },
    formatToggleOn: function formatToggleOn() {
        return "Mostra visuale a scheda";
    },
};
Object.assign($.fn.bootstrapTable.defaults, $.fn.bootstrapTable.locales["it-IT"]);
