{{-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Page</title>
    <link rel="stylesheet" href="styles_main.css">

</head> --}}

@extends('users.users.layout')

@section('content')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">


<style>

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #223E9C;
    color: #e6e6e6;
    margin: 0;
    padding: 0;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: 20px auto;
    background-color: #223E9C;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #444;
    padding-bottom: 10px;
    color: #fff;
}

.header h1 {
    font-size: 24px;
    margin: 0;
}

.header-right {
    display: flex;
    gap: 10px;
}

.icon-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 20px;
    color: #e6e6e6;
    transition: color 0.3s;
}

.icon-btn:hover {
    color: #ff9800;
}

.summary {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    font-size: 14px;
}

.actions {
    display: flex;
    gap: 10px;
    margin: 10px 0;
}

.action-btn {
    padding: 10px 20px;
    background-color: #007bff;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.action-btn:hover {
    background-color: #0056b3;
}

.transactions-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    color: #fff;
}

.transactions-table thead {
    background-color: #6610f2;
}

.transactions-table th, .transactions-table td {
    padding: 10px;
    border: 0px;
    /* 1px solid #555; */
    text-align: left;
}

.transactions-table tbody tr:nth-child(even) {
    background-color: #6610f2;
}

.transactions-table tbody tr:nth-child(odd) {
    background-color: #6610f2;
}

.transactions-table tbody tr:hover {
    background-color: #444;
}

.client-link {
    color: #ff9800;
    text-decoration: underline;
}

.client-link:hover {
    color: #ffa726;
    text-decoration: none;
}


/* Modal Styling */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    background-color: #6610f2;
    margin: 15% auto;
    padding: 20px;
    border-radius: 8px;
    width: 80%;
    max-width: 600px;
    position: relative;
}

.modal-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.close-btn {
    position: absolute;
    top: 10px;
    right: 20px;
    font-size: 24px;
    cursor: pointer;
}

.modal-header i {
    font-size: 24px;
    color: #ff9800;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-group {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
}

.form-group input {
    width: 100%;
    padding: 8px;
    border: 1px solid #444;
    border-radius: 4px;
    background-color: #6610f2;
    color: #e6e6e6;
}

.search-container {
    margin: 20px 0;
}

.search-container input {
    width: 100%;
    padding: 10px;
    border: 1px solid #444;
    border-radius: 4px;
    background-color: #6610f2;
    color: #e6e6e6;
}

.pagination {
    display: flex;
    justify-content: center;
    margin: 20px 0;
}

.page-btn {
    background-color: #007bff;
    color: #fff;
    border: none;
    border-radius: 4px;
    padding: 10px 20px;
    margin: 0 5px;
    cursor: pointer;
}

.page-btn:hover {
    background-color: #1e1e1e;
}


/* Modal Styling */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    background-color: #6610f2;
    margin: 15% auto;
    padding: 20px;
    border-radius: 8px;
    width: 80%;
    max-width: 800px;
    position: relative;
}

.modal-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.close-btn {
    position: absolute;
    top: 10px;
    right: 20px;
    font-size: 24px;
    cursor: pointer;
}

.modal-header i {
    font-size: 24px;
    color: #ff9800;
}

#transactionDetails {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

#transactionDetails div {
    display: flex;
    justify-content: space-between;
    padding: 10px;
    border-bottom: 1px solid #444;
}


/* Fullscreen button styling */
.fullscreen-btn {
    position: absolute;
    top: 10px;
    right: 60px;
    padding: 10px 20px;
    background-color: #1e1e1e;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    z-index: 1001; /* Ensure it's above other elements */
}

.fullscreen-btn:hover {
    background-color: #1e1e1e;
}

/* Fullscreen mode */
.modal.fullscreen .modal-content {
    width: 100%;
    height: 100%;
    margin: 0;
    border-radius: 0;
    padding: 20px;
}

.modal.fullscreen .fullscreen-btn {
    display: none; /* Hide fullscreen button in fullscreen mode */
}



</style>
<body>
    <div class="container">
        <header class="header">
            <div class="header-left">
                <h1>LGD Transactions</h1>
            </div>
            <div class="header-right">
                <button class="icon-btn" id="refreshBtn"><i class="fas fa-sync-alt"></i></button>
                <button class="icon-btn" id="deleteBtn"><i class="fas fa-trash"></i></button>
                <button class="icon-btn" id="addBtn"><i class="fas fa-plus"></i></button>
            </div>
        </header>
        <div class="summary">
            <p>N: 10 &nbsp; D: 40,600.00 &nbsp; W: 0.00 &nbsp; Net: 40,600.00</p>
            <p>Charges: 0.00 &nbsp; Bal: 40,600.00</p>
        </div>
        <div class="actions">
            <button class="action-btn">Transaction history (mo)</button>
            <button class="action-btn">Product ratios</button>
        </div>

        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search transactions...">
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <button class="page-btn" id="prevPageBtn">&laquo; Previous</button>
            <button class="page-btn" id="nextPageBtn">Next &raquo;</button>
        </div>

        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Client no</th>
                    <th>Client name</th>
                    <th>Product</th>
                    <th>Trans date</th>
                    <th>Amount</th>
                    <th>Charge</th>
                    <th>Mode</th>
                    <th>Notes</th>
                    <th>Userstamp</th>
                    <th>Datestamp</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>AMBROSE KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>

                <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>AMBROSE KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>

                <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>         <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>   

                <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>syda KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>       
                
                <tr>
                    <td><a href="#" class="client-link">IMC000001072</a></td>
                    <td>AMBROSE KIZITO OTIENO</td>
                    <td>ORDINARY</td>
                    <td>27-Jan-2021</td>
                    <td>4,000.00</td>
                    <td>0.00</td>
                    <td>S/IMPORT</td>
                    <td>IMPORTED FROM SACCOSMART.COM</td>
                    <td>gk-api</td>
                    <td>27-Jan-2021 - 03:27:51 pm</td>
                </tr>
                <!-- Add more rows as needed -->
            </tbody>
        </table>
    </div>


    <!-- Modal Structure -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" id="modalCloseBtn">&times;</span>
        <div class="modal-header">
            <i class="fas fa-plus"></i> <!-- Icon on top -->
            <h2>Add New Transaction</h2>
        </div>
        <form id="modalForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="clientNo">Client No:</label>
                    <input type="text" id="clientNo" name="clientNo">
                </div>
                <div class="form-group">
                    <label for="clientName">Client Name:</label>
                    <input type="text" id="clientName" name="clientName">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="product">Product:</label>
                    <input type="text" id="product" name="product">
                </div>
                <div class="form-group">
                    <label for="transDate">Transaction Date:</label>
                    <input type="date" id="transDate" name="transDate">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="amount">Amount:</label>
                    <input type="text" id="amount" name="amount">
                </div>
                <div class="form-group">
                    <label for="charge">Charge:</label>
                    <input type="text" id="charge" name="charge">
                </div>
            </div>
            <button type="submit" class="action-btn">Submit</button>
        </form>
    </div>
</div>

<!-- Search Bar -->
<div class="search-container">
    <input type="text" id="searchInput" placeholder="Search transactions...">
</div>

<!-- Pagination -->
<div class="pagination">
    <button class="page-btn" id="prevPageBtn">&laquo; Previous</button>
    <button class="page-btn" id="nextPageBtn">Next &raquo;</button>
</div>



<!-- Detailed View Modal -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" id="detailModalCloseBtn">&times;</span>
        <button class="fullscreen-btn" id="fullscreenBtn">Full Screen</button>
        <h2>Transaction Details</h2>
        <div id="transactionDetails">
            <!-- Details will be populated here -->
        </div>
    </div>
</div>


<script>
document.getElementById('refreshBtn').addEventListener('click', () => {
    alert('Refresh button clicked!');
    // Add refresh functionality here
});

document.getElementById('deleteBtn').addEventListener('click', () => {
    alert('Delete button clicked!');
    // Add delete functionality here
});

document.getElementById('addBtn').addEventListener('click', () => {
    alert('Add button clicked!');
    // Add add functionality here
});


// Modal functionality
const modal = document.getElementById('modal');
const modalCloseBtn = document.getElementById('modalCloseBtn');
const addBtn = document.getElementById('addBtn');

addBtn.addEventListener('click', () => {
    modal.style.display = 'block';
});

modalCloseBtn.addEventListener('click', () => {
    modal.style.display = 'none';
});

window.addEventListener('click', (event) => {
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});

// Search functionality
const searchInput = document.getElementById('searchInput');
const tableRows = document.querySelectorAll('.transactions-table tbody tr');

searchInput.addEventListener('input', () => {
    const searchTerm = searchInput.value.toLowerCase();
    tableRows.forEach(row => {
        const cells = row.getElementsByTagName('td');
        let rowContainsTerm = false;
        for (let i = 0; i < cells.length; i++) {
            if (cells[i].textContent.toLowerCase().includes(searchTerm)) {
                rowContainsTerm = true;
                break;
            }
        }
        row.style.display = rowContainsTerm ? '' : 'none';
    });
});

// Pagination functionality (basic example)
let currentPage = 1;
const rowsPerPage = 5;
const totalPages = Math.ceil(tableRows.length / rowsPerPage);

const updatePagination = () => {
    tableRows.forEach((row, index) => {
        row.style.display = (index >= (currentPage - 1) * rowsPerPage && index < currentPage * rowsPerPage) ? '' : 'none';
    });
};

const prevPageBtn = document.getElementById('prevPageBtn');
const nextPageBtn = document.getElementById('nextPageBtn');

prevPageBtn.addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage--;
        updatePagination();
    }
});

nextPageBtn.addEventListener('click', () => {
    if (currentPage < totalPages) {
        currentPage++;
        updatePagination();
    }
});
const detailModal = document.getElementById('detailModal');
const detailModalCloseBtn = document.getElementById('detailModalCloseBtn');
const fullscreenBtn = document.getElementById('fullscreenBtn');

// When a transaction number is clicked
document.querySelectorAll('.client-link').forEach(link => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        const clientNo = link.getAttribute('data-client-no');
        showTransactionDetails(clientNo);
        detailModal.style.display = 'block';
    });
});

detailModalCloseBtn.addEventListener('click', () => {
    detailModal.style.display = 'none';
    detailModal.classList.remove('fullscreen');
});

fullscreenBtn.addEventListener('click', () => {
    detailModal.classList.toggle('fullscreen');
    fullscreenBtn.textContent = detailModal.classList.contains('fullscreen') ? 'Exit Full Screen' : 'Full Screen';
});

window.addEventListener('click', (event) => {
    if (event.target === detailModal) {
        detailModal.style.display = 'none';
        detailModal.classList.remove('fullscreen');
    }
});

// Function to show transaction details in modal
function showTransactionDetails(clientNo) {
    const transactionDetails = document.getElementById('transactionDetails');

    // Clear previous details
    transactionDetails.innerHTML = '';

    // For demonstration purposes, using static data
    // You should replace this with actual data from your backend
    const details = {
        'IMC000001072': {
            clientNo: 'IMC000001072',
            clientName: 'AMBROSE KIZITO OTIENO',
            product: 'ORDINARY',
            transDate: '27-Jan-2021',
            amount: '4,000.00',
            charge: '0.00',
            mode: 'S/IMPORT',
            notes: 'IMPORTED FROM SACCOSMART.COM',
            userstamp: 'gk-api',
            datestamp: '27-Jan-2021 - 03:27:51 pm'
        }
    };

    const transaction = details[clientNo] || {};

    Object.keys(transaction).forEach(key => {
        const detailDiv = document.createElement('div');
        detailDiv.innerHTML = `<strong>${capitalizeFirstLetter(key.replace(/([A-Z])/g, ' $1'))}:</strong> ${transaction[key]}`;
        transactionDetails.appendChild(detailDiv);
    });
}

// Capitalize first letter
function capitalizeFirstLetter(string) {
    return string.charAt(0).toUpperCase() + string.slice(1);
}

// Initialize table display
updatePagination();

</script>


    <script src="script.js"></script>
</body>


@endsection
