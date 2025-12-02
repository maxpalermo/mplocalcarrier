class BrtLocalTable {
    table = null;
    thead = null;
    tbody = null;
    rows = [];
    currentPage = 1;
    pageSize = 50;
    totalPages = 1;
    feedback = null;
    header = [];
    form = null;
    fileInput = null;
    fileLabel = null;
    uploadBtn = null;
    tableWrapper = null;
    paginationWrapper = null;

    constructor(rows, pageSize = 50) {
        this.init(rows, pageSize);
    }

    init(rows, pageSize = 50) {
        this.form = document.getElementById('xlsx-upload-form');
        this.fileInput = document.getElementById('xlsxFile');
        this.fileLabel = document.getElementById('xlsxFileLabel');
        this.feedback = document.getElementById('uploadFeedback');
        this.uploadBtn = document.getElementById('uploadBtn');
        this.tableWrapper = document.getElementById('brt-table-wrapper');
        this.paginationWrapper = document.getElementById('brt-pagination-wrapper');
        this.rows = this._removeDuplicates(rows);
        this.pageSize = pageSize;
        this.currentPage = 1;
        this.renderTable();
        this.renderPagination();
    }

    _removeTable() {
        const oldTable = document.getElementById('xlsx-preview-table');
        if (oldTable) oldTable.remove();
    }

    _createTable() {
        const self = this;

        self.table = document.createElement('table');
        self.table.id = 'xlsx-preview-table';
        self.table.className = 'table table-bordered table-sm mt-3';

        const thead = document.createElement('thead');
        const tbody = document.createElement('tbody');

        self.table.appendChild(thead);
        self.table.appendChild(tbody);

        self.thead = self.table.querySelector('thead');
        self.tbody = self.table.querySelector('tbody');
    }

    _removeDuplicates(rows) {
        const uniqueCities = [];
        const seenCities = new Set();

        for (const item of rows) {
            if (!seenCities.has(item.dlyloc)) {
                seenCities.add(item.dlyloc);
                uniqueCities.push(item);
            }
        }

        return uniqueCities;
    }

    getRows() {
        return this.rows;
    }

    async renderTable() {
        const self = this;
        // Rimuovi tabella precedente
        self._removeTable();
        self._createTable();

        let start = (self.currentPage - 1) * self.pageSize;
        let end = Math.min(start + self.pageSize, self.rows.length);
        const chunk = self.rows.splice(start, end);

        // 1. Estrai le colonne (chiavi) dal primo oggetto
        self.header = Object.keys(chunk[0]);

        // 3. Crea l'header (thead)
        const headerRow = document.createElement('tr');

        //Creo l'intestazione
        self.header.forEach(col => {
            const th = document.createElement('th');
            th.textContent = col.toUpperCase(); // Nome colonna in maiuscolo
            headerRow.appendChild(th);
        });
        self.thead.appendChild(headerRow);

        //Creo il contenuto
        chunk.forEach(row => {
            const tbodyRow = document.createElement('tr');
            const columns = Object.keys(row);

            columns.forEach(col => {
                const value = row[col];
                const td = document.createElement('td');
                td.textContent = value;
                tbodyRow.appendChild(td);
            });

            self.tbody.appendChild(tbodyRow);
        });

        const tableWrapper = document.getElementById('brt-table-wrapper');
        tableWrapper.innerHTML = '';
        tableWrapper.appendChild(self.table);
    }

    renderPagination() {
        const self = this;
        let oldPagination = document.getElementById('xlsx-pagination');
        if (oldPagination) oldPagination.remove();

        self.totalPages = Math.ceil(self.rows.length / self.pageSize);

        if (self.totalPages <= 1) return;

        let nav = document.createElement('nav');
        nav.id = 'xlsx-pagination';
        nav.className = 'mt-2';
        let ul = document.createElement('ul');
        ul.className = 'pagination pagination-sm';

        // Prev
        let prevLi = document.createElement('li');
        prevLi.className = 'page-item' + (self.currentPage === 1 ? ' disabled' : '');
        let prevBtn = document.createElement('button');
        prevBtn.className = 'page-link';
        prevBtn.innerHTML = '&laquo;';
        self._bindPagination(prevBtn, 'prev');
        prevLi.appendChild(prevBtn);
        ul.appendChild(prevLi);

        // Numeri pagina (max 5 visibili)
        let startPage = Math.max(1, self.currentPage - 2);
        let endPage = Math.min(self.totalPages, startPage + 4);
        if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);
        for (let i = startPage; i <= endPage; i++) {
            let li = document.createElement('li');
            li.className = 'page-item' + (i === self.currentPage ? ' active' : '');
            let btn = document.createElement('button');
            btn.className = 'page-link';
            btn.textContent = i;
            btn.dataset.page = i;
            self._bindPagination(btn, 'link');
            li.appendChild(btn);
            ul.appendChild(li);
        }

        // Next
        let nextLi = document.createElement('li');
        nextLi.className = 'page-item' + (self.currentPage === self.totalPages ? ' disabled' : '');
        let nextBtn = document.createElement('button');
        nextBtn.className = 'page-link';
        nextBtn.innerHTML = '&raquo;';
        self._bindPagination(nextBtn, 'next');
        nextLi.appendChild(nextBtn);
        ul.appendChild(nextLi);

        nav.appendChild(ul);
        // Inserisci la paginazione dopo la tabella
        const paginationWrapper = document.getElementById('brt-pagination-wrapper');
        paginationWrapper.innerHTML = '';
        paginationWrapper.appendChild(nav);
    }

    _bindPagination(btn, type) {
        const self = this;
        switch (type) {
            case 'prev':
                btn.onclick = function() {
                    if (self.currentPage > 1) {
                        self.currentPage -= 1;
                        self.renderTable();
                        self.renderPagination();
                    }
                };
                break;
            case 'next':
                btn.onclick = function() {
                    if (self.currentPage < self.totalPages) {
                        self.currentPage++;
                        self.renderTable();
                        self.renderPagination();
                    }
                };
                break;
            case 'link':
                btn.onclick = function() {
                    self.currentPage = btn.dataset.page;
                    self.renderTable();
                    self.renderPagination();
                };
                break;
        }
    }
}

class ImportExcel {
    rows = [];
    chunk = [];
    chunkSize = 100;
    progress = 0;
    steps = 0;
    totalSteps = 0;
    percent = 0;
    inserted = 0;
    done = false;
    li = {
        'totalRows': null,
        'progress': null,
        'step': null,
        'steps': null,
        'inserted': null,
        'done': null
    };

    constructor(rows) {
        this.rows = rows;
        this.totalSteps = Math.ceil(rows.length / this.chunkSize);
        this.init();
    }

    init() {
        let dialog = document.getElementById('brt-dialog-import');
        if (dialog) {
            dialog.remove();
        }

        dialog = this._renderDialog();
    }

    _setProgress() {
        this.steps++;
        this.percent = ((this.steps - 1) / this.totalSteps) * 100;
        this.inserted = (this.steps - 1) * this.chunkSize;
        if (this.steps == this.totalSteps) {
            this.done = true;
        }

        this.li.totalRows = this.totalRows;
        this.li.progress = this.percent + " %";
        this.li.step = this.steps;
        this.li.totalSteps = this.totalSteps;
        this.li.inserted = this.inserted;
        this.li.done = this.done ? "SI" : "NO";
    }

    _bindDialog() {
        const self = this;
        // Disabilita chiusura con ESC
        self.dialog.addEventListener('cancel', (event) => {
            // Previene il tasto ESC
            event.preventDefault();
            return false;
        });

        // Disabilita chiusura cliccando sul backdrop
        self.dialog.addEventListener('click', (event) => {
            if (event.target === self.dialog) {
                // Verifica se il click è sul backdrop
                event.preventDefault();
                return false;
            }
        });
    }

    _bindDialogLi() {
        this.li.totalRows = this.dialog.querySelector("#import.totalRows");
        this.li.progress = this.dialog.querySelector("#import.progress");
        this.li.step = this.dialog.querySelector("#import.step");
        this.li.steps = this.dialog.querySelector("#import.steps");
        this.li.inserted = this.dialog.querySelector("#import.inserted");
        this.li.done = this.dialog.querySelector("#import.done");

        console.log("DIALOG", this.dialog, "LI", this.li);
    }

    _renderDialog() {
        const self = this;
        self._setProgress();
        const dialog = `
            <dialog class="bootstrap" id="brt-dialog-import">
                <div class="card">
                    <div class="card-header d-flex justify-content-center align-items-center">
                        <span class="material-icons">hourglass</span>
                        <span class="title">Importazione Località Bartolini.</span>
                    </div>
                </div>
                <div class="card-body align-items-top">
                    <h1>Importazione in corso...</h1>
                    <ul>
                        <li>Totale righe: <span id="import.totalRows">${self.rows.length}</span></li>
                        <li>Progresso: <span id="import.progress">${self.progress} %</span></li>
                        <li>Passo corrente: <span id="import.step">${self.steps}</span></li>
                        <li>Passi totali: <span id="import.steps">${self.totalSteps}</span></li>
                        <li>Righe inserite: <span id="import.inserted">${self.inserted}</span></li>
                        <li>Terminato: <span id="import.done">${self.done?"SI":"NO"}</span></li>
                    </ul>
                </div>
                <div class="card-footer d-flex justify-content-center align-items-center">
                    <button class="btn btn-primary" onclick="document.getElementById('brt-dialog-import').close();">
                        <span class="material-icons">close</span>
                        <span class="label">CHIUDI</span>
                    </button>
                </div>
            </dialog>
        `;

        const template = document.createElement('template');
        template.innerHTML = dialog;

        const fragment = template.content.cloneNode(true);
        const dialogElement = fragment.querySelector('dialog');

        // Aggiungi al DOM e restituisci l'elemento
        document.body.appendChild(fragment);
        this.dialog = dialogElement;

        this._bindDialog();
        this._bindDialogLi();
    }

    _updateDialog() {
        this.li.progress.textContent = this.progress + " %";
        this.li.steps.textContent = this.step;
        this.li.inserted.textContent = this.inserted;
        this.li.done = this.done ? "SI" : "NO";

        if (this.done) {
            alert("Operazione eseguita.");
        }
    }

    showDialog() {
        this.dialog.showModal();
    }

    async chunkImport() {
        const self = this;
        const chunk = self.rows.splice(0, 100);
        if (!chunk) {
            self.done = true;
            return true;
        }

        const request = await fetch(importUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                chunk: chunk
            })
        });

        const response = await request.json();

        if (response.success) {
            self._setProgress();
            self._updateDialog();
        }

        return self.chunkImport();
    }
}

document.addEventListener('DOMContentLoaded', async (e) => {
    e.preventDefault();

    const form = document.getElementById('xlsx-upload-form');
    const fileInput = document.getElementById('xlsxFile');
    const fileLabel = document.getElementById('xlsxFileLabel');
    const feedback = document.getElementById('uploadFeedback');
    const uploadBtn = document.getElementById('uploadBtn');
    let tableClass = null;
    let importClass = null;

    // Mostra il nome del file selezionato nel nuovo componente custom
    fileInput.addEventListener('change', function(e) {
        var fileName = e.target.files[0] ? e.target.files[0].name : 'Scegli file...';
        document.getElementById('mplcFileText').textContent = fileName;
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        feedback.innerHTML = '';
        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm spinner-custom" role="status" aria-hidden="true"></span> Caricamento...';

        const file = fileInput.files[0];
        if (!file) {
            feedback.innerHTML = '<div class="alert alert-warning">Seleziona un file prima di caricare.</div>';
            uploadBtn.disabled = false;
            uploadBtn.innerHTML = '<i class="material-icons mr-1" style="vertical-align: middle;">cloud_upload</i> Carica';
            return;
        }

        const formData = new FormData();
        formData.append('xlsxFile', file);

        try {
            const request = await fetch(uploadUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin'
            })

            const response = await request.json();

            if (response.success) {
                feedback.innerHTML = '<div class="alert alert-success">' + (response.message || 'File caricato con successo!') + '</div>';

                // Mostra tabella con paginazione se ci sono dati
                const rows = response.data || [];
                if (rows && Array.isArray(rows) && rows.length > 0) {
                    tableClass = new BrtLocalTable(rows);

                    // Aggiungi pulsante Importa accanto a Carica
                    let importBtn = document.getElementById('import-xlsx-btn');
                    if (importBtn) importBtn.remove();

                    importBtn = document.createElement('button');
                    importBtn.id = 'import-xlsx-btn';
                    importBtn.className = 'btn btn-success ml-2';
                    importBtn.innerHTML = '<i class="material-icons mr-1" style="vertical-align: middle;">publish</i> Importa';
                    uploadBtn.parentNode.insertBefore(importBtn, uploadBtn.nextSibling);

                    importBtn.onclick = async () => {
                        importBtn.disabled = true;
                        importBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Importazione...';

                        importClass = new ImportExcel(tableClass.getRows());
                        importClass.showDialog();

                        await importClass.chunkImport();
                    };
                } else {
                    feedback.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Errore durante il caricamento.') + '</div>';
                }

                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<i class="material-icons mr-1" style="vertical-align: middle;">cloud_upload</i> Carica';
            }
        } catch (error) {

            feedback.innerHTML = '<div class="alert alert-danger">Errore di rete: ' + error + '</div>';
        }
    });
});