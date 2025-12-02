class BSTable {
    tableId = null;
    table = null;
    adminControllerUrl = null;

    constructor(tableId, adminControllerUrl) {
        this.tableId = tableId;
        this.adminControllerUrl = adminControllerUrl;
        this.table = document.getElementById(tableId);
        this.init();
    }

    init() {
        // Inizializzazione della tabella
        console.log(`BSTable initializing for: ${this.tableId}`);
        this.initTable();
    }

    initTable() {
        const self = this;
        const tableId = `#${self.tableId}`;

        $(tableId).bootstrapTable({
            url: self.adminControllerUrl,
            method: "post",
            contentType: "application/x-www-form-urlencoded",
            queryParams: function (params) {
                console.log("QueryParams", params);

                return {
                    ajax: 1,
                    action: "getBrtCitiesList",
                    limit: params.limit,
                    offset: params.offset,
                    search: params.search,
                    sort: params.sort == undefined ? "a.prov, a.localita" : params.sort,
                    order: params.order == undefined ? "asc" : params.order,
                    filter: params.filter == undefined ? "" : params.filter,
                };
            },
            search: false,
            filterControl: true,
            filterControlVisible: true,
            filterControlSearchClear: true,
            showFilterControlSwitch: true,
            searchOnEnterKey: true,
            sortSelectOptions: true,
            serverSort: true,
            sidePagination: "server",
            pagination: true,
            showRefresh: true,
            showColumns: false,
            striped: true,
            condensed: true,
            pageSize: 25,
            pageList: [10, 25, 50, 100, 250, 500],
            locale: "it-IT",
            classes: "table table-bordered table-hover",
            theadClasses: "thead-light",
            showExport: false,
            toolbar: "#toolbar-table",
            uniqueId: "id_carrier_brt_localita",
            detailView: false, // Imposta a true per avere il dettaglio della riga
            detailFormatter: (_, row) => {
                return '<div id="detail-' + row.id_carrier_brt_localita + '">Caricamento...</div>';
            },
            onExpandRow: (_, row, $detail) => {
                //Per ora non serve, ma lasciamo il codice per futura implementazione
                console.log("Expand row for:", row);
                return;

                fetch(adminControllerUrl, {
                    method: "POST",
                    body: new URLSearchParams({
                        action: "getTableStockServiceByProductId",
                        ajax: 1,
                        id_product: row.id_product,
                    }),
                })
                    .then((response) => response.json())
                    .then((data) => {
                        // data.table è l’HTML generato dal Twig detailsStockServiceRow.html.twig
                        $detail.html(data.table);
                    })
                    .catch((error) => {
                        console.error("Errore caricamento dettaglio:", error);
                        $detail.html('<div class="text-danger">Errore nel caricamento dei dettagli.</div>');
                    });
            },
            iconsPrefix: "icon", // usa Font Awesome invece delle glyphicons
            icons: {
                detailOpen: "icon-plus icon-2x", // icona quando è chiuso
                detailClose: "icon-minus icon-2x", // icona quando è aperto
            },
            onPostBody: function () {
                console.log(`Bootstrap ${self.tableId} Table initialized successfully`);
                self.fixDropDownPagination();
                self.bindActionButtons();
                self.setBootstrapTableIcons();
            },
            columns: [
                {
                    field: "check",
                    title: "Seleziona",
                    align: "center",
                    width: 50,
                    sortable: false,
                    checkbox: true,
                },
                {
                    field: "id_carrier_brt_localita",
                    title: "ID",
                    align: "left",
                    sortable: true,
                    uniqueId: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "cap",
                    title: "CAP",
                    align: "left",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "localita",
                    title: "Località",
                    align: "left",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "prov",
                    title: "Provincia",
                    align: "left",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "zone",
                    title: "Zona",
                    align: "center",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "tempi",
                    title: "Tempi di Consegna",
                    align: "center",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        return `<span style="font-family:'monospace';">${value}</span>`;
                    },
                },
                {
                    field: "alias",
                    title: "Alias",
                    align: "center",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        const values = JSON.parse(row.alias);

                        if (values.length) {
                            let html = "";
                            values.forEach(function (value) {
                                html += `<span class="badge badge-primary mr-1 mb-1">${value}</span>`;
                            });

                            return html;
                        }

                        return "--";
                    },
                },
                {
                    field: "carrier",
                    title: "Corriere",
                    align: "center",
                    sortable: true,
                    filterControl: "input",
                    formatter: function (value, row, index) {
                        const values = JSON.parse(value);
                        let html = "";

                        if (values == null) {
                            return "--";
                        }

                        if (!values.length) {
                            return "--";
                        }

                        values.forEach(function (value) {
                            html += `<span class="badge badge-primary mr-1 mb-1" style="font-family:'monospace';font-size: 0.75rem;">${value}</span>`;
                        });

                        return html;
                    },
                },
                {
                    field: "active",
                    title: "Attivo",
                    align: "center",
                    sortable: true,
                    filterControl: "select",
                    formatter: function (value, row, index) {
                        if (row.active == 1) {
                            return `<span class="badge badge-success" style="font-family:'monospace';font-size: 1.0rem;">Sì</span>`;
                        } else {
                            return `<span class="badge badge-danger" style="font-family:'monospace';font-size: 1.0rem;">No</span>`;
                        }
                    },
                },
                {
                    field: "date_add",
                    title: "Data Inserimento",
                    align: "center",
                    sortable: true,
                    formatter: function (value, row, index) {
                        return row.date_add;
                    },
                },

                {
                    field: "date_upd",
                    title: "Data Aggiornamento",
                    align: "center",
                    sortable: true,
                    formatter: function (value, row, index) {
                        return row.date_upd;
                    },
                },
                {
                    field: "action",
                    title: "Azioni",
                    align: "center",
                    width: 50,
                    sortable: false,
                    formatter: function (value, row, index) {
                        if (row.active == 0) {
                            return `
                            <div class="d-flex justify-content-center align-items-center gap-2">
                                <button type="button" class="btn btn-primary btn-sm" name="btn-edit-alias" title="Alias" data-id="${row.id_carrier_brt_localita}">
                                    <span class="material-icons">edit</span>
                                </button>
                                <button type="button" class="btn btn-success btn-sm" name="btn-enable-record" title="Abilita la riga" data-id="${row.id_carrier_brt_localita}">
                                    <span class="material-icons">check</span>
                                </button>
                            </div>
                        `;
                        }
                        return `
                            <div class="d-flex justify-content-center align-items-center gap-2">
                                <button type="button" class="btn btn-primary btn-sm" name="btn-edit-alias" title="Alias" data-id="${row.id_carrier_brt_localita}">
                                    <span class="material-icons">edit</span>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" name="btn-disable-record" title="Disabilita la riga" data-id="${row.id_carrier_brt_localita}">
                                    <span class="material-icons">close</span>
                                </button>
                            </div>
                        `;
                    },
                },
            ],
        });
    }

    fixDropDownPagination() {
        $(".fixed-table-pagination .dropdown-toggle")
            .off("click")
            .on("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                const $btn = $(this);
                const $menu = $btn.closest(".btn-group").find(".dropdown-menu");

                $(".fixed-table-pagination .dropdown-menu").not($menu).removeClass("show");
                $menu.toggleClass("show");
            });

        // Normalizza il markup del dropdown page-size a Bootstrap 3
        $(".fixed-table-pagination .btn-group.dropdown").each(function () {
            var $group = $(this);
            var $menuDiv = $group.find("> .dropdown-menu");

            if ($menuDiv.length) {
                // Se non è già <ul>, converti
                if ($menuDiv.prop("tagName") !== "UL") {
                    var $ul = $('<ul class="dropdown-menu" role="menu"></ul>');

                    $menuDiv.find("a").each(function () {
                        var $a = $(this);
                        var $li = $("<li></li>");
                        $a.removeClass("dropdown-item"); // classe BS4/5 inutile qui
                        $li.append($a);
                        $ul.append($li);
                    });

                    $menuDiv.replaceWith($ul);
                }
            }

            // Assicura data-toggle (non data-bs-toggle) e inizializza il plugin
            var $btn = $group.find("> .dropdown-toggle");
            if ($btn.attr("data-bs-toggle") === "dropdown") {
                $btn.removeAttr("data-bs-toggle").attr("data-toggle", "dropdown");
            }
            if (typeof $.fn.dropdown === "function") {
                $btn.dropdown();
            }
        });

        $("button[name=filterControlSwitch]").html("<i class='material-icons'>filter_list</i>");

        $(document)
            .off("click.bs-table-page-size")
            .on("click.bs-table-page-size", function () {
                $(".fixed-table-pagination .dropdown-menu").removeClass("show");
            });
    }

    setBootstrapTableIcons() {
        document.querySelectorAll("button[name=refresh] i").forEach((i) => {
            i.setAttribute("class", "material-icons");
            i.innerHTML = "refresh";
        });

        document.querySelectorAll("button[name=clearSearch] i").forEach((i) => {
            i.setAttribute("class", "material-icons");
            i.innerHTML = "clear";
        });
    }

    bindActionButtons() {
        const $table = $("#table-carrier-localita");
        const btnEditAction = document.querySelectorAll('button[name="btn-edit-alias"]');
        const btnDeleteAction = document.querySelectorAll('button[name="btn-delete-localita"]');
        const btnAddAction = document.getElementById("btn-add-localita");
        const btnEnableAction = document.querySelectorAll('button[name="btn-enable-record"]');
        const btnDisableAction = document.querySelectorAll('button[name="btn-disable-record"]');
        const adminControllerUrl = this.adminControllerUrl;

        console.log("btnEditAction", btnEditAction.length);
        console.log("btnDeleteAction", btnDeleteAction.length);
        console.log("btnAddAction", btnAddAction.id);

        btnAddAction.addEventListener("click", function (event) {
            // Gestisci il pulsante "Aggiungi Località"
            console.log("Aggiungi Località");
        });

        btnEditAction.forEach(function (button) {
            button.addEventListener("click", function (event) {
                const id = button.dataset.id;
                const row = $table.bootstrapTable("getRowByUniqueId", id);
                showEditAlias(row);
            });
        });

        btnEnableAction.forEach(function (button) {
            button.addEventListener("click", async (e) => {
                e.preventDefault();
                const id = button.dataset.id;
                const response = await fetch(adminControllerUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams({
                        ajax: 1,
                        action: "enableRecord",
                        id: id,
                    }),
                });
                const data = await response.json();
                if (data.success) {
                    $table.bootstrapTable("updateByUniqueId", {
                        id: id, // chiave primaria
                        row: { active: 1 }, // svuota solo quel campo
                    });

                    showAlert("Record abilitato con successo", "success");
                }
            });
        });

        btnDisableAction.forEach(function (button) {
            button.addEventListener("click", async (e) => {
                e.preventDefault();
                const id = button.dataset.id;
                const response = await fetch(adminControllerUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams({
                        ajax: 1,
                        action: "disableRecord",
                        id: id,
                    }),
                });
                const data = await response.json();
                if (data.success) {
                    $table.bootstrapTable("updateByUniqueId", {
                        id: id, // chiave primaria
                        row: { active: 0 }, // svuota solo quel campo
                    });

                    showAlert("Record disabilitato con successo", "success");
                }
            });
        });

        btnDeleteAction.forEach(function (button) {
            button.addEventListener("click", async (e) => {
                e.preventDefault();
                const id = button.dataset.id;
                const row = $table.bootstrapTable("getRowByUniqueId", id);

                if (!confirm(`Confermi di voler cancellare gli alias della località: ${row.localita}?`)) {
                    return false;
                }

                const response = await fetch(adminControllerUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams({
                        ajax: 1,
                        action: "deleteAlias",
                        id: id,
                    }),
                });

                const data = await response.json();
                if (data.success) {
                    $table.bootstrapTable("updateByUniqueId", {
                        id: id, // chiave primaria
                        row: { alias: "[]" }, // svuota solo quel campo
                    });

                    showAlert("Alias cancellati con successo", "success");
                }
            });
        });
    }
}
