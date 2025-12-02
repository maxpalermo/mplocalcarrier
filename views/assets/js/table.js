class Table {
    tableId = null;
    table = null;
    header = null;
    rows = [];
    thead = null;
    tbody = null;
    tfoot = null;

    constructor(tableId) {
        this.tableId = tableId;
        this.init();
    }

    init() {
        this.createTable();
        this.table.addEventListener('click', this.handleClick.bind(this));
        this.table.addEventListener('change', this.handleChange.bind(this));
    }

    handleClick(event) {
        const target = event.target;
        if (target.tagName === 'INPUT' && target.type === 'checkbox') {
            this.handleCheckboxChange(target);
        }
    }

    handleChange(event) {
        const target = event.target;
        if (target.tagName === 'SELECT') {
            this.handleSelectChange(target);
        }
    }

    handleCheckboxChange(checkbox) {
        const row = checkbox.closest('tr');
        row.classList.toggle('selected');
    }

    handleSelectChange(select) {
        const row = select.closest('tr');
        row.classList.toggle('selected');
    }

    getSelectedRows() {
        return this.table.querySelectorAll('tr.selected');
    }

    getSelectedRowsData() {
        const rows = this.getSelectedRows();
        const data = [];
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            const rowData = {};
            cells.forEach(cell => {
                rowData[cell.dataset.field] = cell.textContent;
            });
            data.push(rowData);
        });
        return data;
    }

    getSelectedRowsIds() {
        const rows = this.getSelectedRows();
        const ids = [];
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            const rowData = {};
            cells.forEach(cell => {
                rowData[cell.dataset.field] = cell.textContent;
            });
            ids.push(rowData);
        });
        return ids;
    }

    createTable() {
        this.table = document.createElement('table');
        this.table.className = 'table table-condensed table-striped table-hover';
        this.table.id = this.tableId;

        this.table.innerHTML = `
            <thead></thead>
            <tbody></tbody>
            <tfoot></tfoot>
        `;

        this.thead = this.table.querySelector("thead");
        this.tbody = this.table.querySelector("tbody");
        this.tfoot = this.table.querySelector("tfoot");
    }

    render(parentElement) {
        parentElement.innerHTML = '';
        parentElement.appendChild(this.table);
    }

    createHeader(header) {
        this.header = header;
        const thead = this.table.querySelector('thead');
        thead.innerHTML = '';
        const tr = document.createElement('tr');
        Object.keys(header).forEach(key => {
            const th = document.createElement('th');
            th.textContent = header[key].label;
            tr.appendChild(th);
        });
        thead.appendChild(tr);
    }

    injectDataRows(rows) {
        const header = this.header;
        const tbody = this.table.querySelector('tbody');
        tbody.innerHTML = '';
        rows.forEach(row => {
            const tr = document.createElement('tr');
            Object.keys(header).forEach(key => {
                if (key in row) {
                    const td = document.createElement('td');
                    td.textContent = row[key];
                    tr.appendChild(td);
                }
            });
            tbody.appendChild(tr);
        });
    }

    async getJsonData(url, params = []) {
        const request = await fetch(url, {
            method: "POST",
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(params)
        });

        const response = await request.json();

        return response;
    }
}