fetch("pickup.php")
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                throw new Error(`Server ${response.status}: ${text}`);
            });
        }
        return response.json();
    })
    .then(data => {
        const tableContainer = document.getElementById("to-be-pickup");

        console.log("Pickup data:", data); // 🔍 debug

        if (data.pickupData && data.pickupData.length > 0) {
            let table = "<tr><th style='padding-left: 30px; padding-right: 30px;'>Buyer</th><th style='padding-left: 30px; padding-right: 30px;'>Pick-up Date</th></tr>";

            data.pickupData.forEach(row => {
                table += `<tr>
          <td >${row.BUYER}</td>
          <td>${row.PICKUP_DATE}</td>
        </tr>`;
            });

            tableContainer.innerHTML = table;
            tableContainer.style.display = "block";
        } else {
            tableContainer.innerHTML = "<p style='padding:10px; color:#555; font-size: 15px;'>No to be pick up found.</p>";
            tableContainer.style.display = "block";
        }
    })
    .catch(error => {
        console.error("Error fetching data:", error);
        const tableContainer = document.getElementById("to-be-pickup");
        tableContainer.innerHTML = "<p style='padding:10px; color:#900; font-size: 15px;'>Error loading pickup data.</p>";
        tableContainer.style.display = "block";
    });
