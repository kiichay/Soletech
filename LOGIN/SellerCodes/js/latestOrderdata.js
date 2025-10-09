fetch("latestOrder.php")
    .then(response => {
        // If server returned non-2xx, read text to show a meaningful message
        if (!response.ok) {
            return response.text().then(text => Promise.reject(new Error(`Server ${response.status}: ${text}`)));
        }
        return response.json();
    })
    .then(data => {
        const tableContainer = document.getElementById("latest-Order");

        // debug: uncomment to inspect server shape in console
        // console.log("Fetched JSON:", data);

        if (data.latestOrderData && data.latestOrderData.length > 0) {
            let table = `<tr>
        <th style="padding-right: 60px; padding-left: 20px;">No.</th>
        <th style="padding-right: 60px;">Name</th>
        <th style="padding-right: 70px;">Size & Color</th>
        <th style="padding-right: 70px;">Quantity</th>
        <th style="padding-right: 70px;">Order Date</th>
        <th style="padding-right: 70px;">Payment</th>
        <th style="padding-right: 70px;">Buyer</th>
      </tr>`;

            data.latestOrderData.forEach(row => {
                table += `<tr>
          <td style="padding-left: 20px;">${row.rowNum}</td>
          <td>${row.NAME}</td>
          <td>${row.SIZE || ''}${row.SIZE && row.COLOR ? ', ' : ''}${row.COLOR || ''}</td>
          <td>${row.QUANTITY}</td>
          <td>${row.ORDER_DATE}</td>
          <td>${row.PAYMENT}</td>
          <td>${row.BUYER}</td>
        </tr>`;
            });

            tableContainer.innerHTML = table;
            tableContainer.style.display = "block";
        } else {
            tableContainer.innerHTML = `<p style="padding:10px; color:#555; font-size: 15px;">No order found.</p>`;
            tableContainer.style.display = "block";
        }
    })
    .catch(error => {
        console.error("Error fetching data:", error);
        const tableContainer = document.getElementById("latest-Order");
        tableContainer.innerHTML = `<p style="padding:10px; color:#900; font-size: 15px;">
        Error loading data. Check console/network for details.
      </p>`;
        tableContainer.style.display = "block";
    });
