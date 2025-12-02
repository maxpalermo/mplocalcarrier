document.addEventListener("DOMContentLoaded", function () {
    console.log("DOMContentLoaded");

    const formDataToObject = (formData) => {
        const object = {};
        formData.forEach((value, key) => {
            // Gestione di checkbox
            if (object[key] !== undefined) {
                if (!Array.isArray(object[key])) {
                    object[key] = [object[key]];
                }
                object[key].push(value);
            } else {
                object[key] = value;
            }
        });
        return object;
    };

    // Inizializza tutti gli switch
    var formSwitches = document.querySelectorAll(".ps-switch");
    if (formSwitches.length > 0) {
        for (var i = 0; i < formSwitches.length; i++) {
            // Verifica se lo switch ha già un wrapper
            if (!formSwitches[i].parentNode.classList.contains("switch-input")) {
                // Crea il wrapper per lo switch
                var switchWrapper = document.createElement("span");
                switchWrapper.className = "switch-input";
                formSwitches[i].parentNode.insertBefore(switchWrapper, formSwitches[i]);
                switchWrapper.appendChild(formSwitches[i]);
            }
        }
    }

    const btnModalAddCarrierCity = document.getElementById("btnModalAddCarrierCity");
    btnModalAddCarrierCity.addEventListener("click", () => {
        const modalAddCarrierCity = document.getElementById("modalAddCarrierCity");
        modalAddCarrierCity.showModal();
    });

    const btnAddCarrierCity = document.getElementById("btnAddCarrierCity");
    btnAddCarrierCity.addEventListener("click", async () => {
        if (confirm("Sei sicuro di voler aggiungere questa località?")) {
            const formData = new FormData(document.getElementById("modalAddCarrierCity").querySelector("form"));
            const response = await fetch(addCarrierCityUrl, {
                method: "POST",
                body: formData,
            });
            const data = await response.json();
            console.log(data);
            if (data.success) {
                alert("Località aggiunta con successo!");
            } else {
                alert("Errore durante l'aggiunta della località!");
            }
            modalAddCarrierCity.close();
        } else {
            alert("Operazione annullata!");
        }
    });
});
