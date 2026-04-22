<?php
session_start(); // Start session to access user data

// Redirect to login if session does not exist
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: index.php"); // Redirect to login page
    exit;
}

// Fetch user details from session
$user_id = $_SESSION['user_id'];
$role = htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8');
$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); // Default to empty string if not set
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found</title>

    <!-- Styles -->
    <?php include "styles/styles.php"; ?>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Cloak Style -->
    <style>
        [x-cloak] {
            display: none;
        }

        /* Fixed table layout */
        .fixed-table {
            table-layout: fixed;
            width: 100%;
        }

        .fixed-table th,
        .fixed-table td {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Column widths */
        .col-image {
            width: 100px;
        }

        .col-name {
            width: 150px;
        }

        .col-desc {
            width: 200px;
        }

        .col-room {
            width: 120px;
        }

        .col-date-found {
            width: 100px;
        }

        .col-status {
            width: 100px;
        }

        .col-date-claimed {
            width: 100px;
        }

        .col-claimed-by {
            width: 150px;
        }

        .col-action {
            width: 100px;
        }
    </style>
</head>

<body>
    <div x-data="{
    open: true,
        modalShow: false,
        modalEditShow: false,
        firstname: 'John',
        lastname: 'Doe',
        role: 'Admin',
        lostItems: [],
        
        // Search and filtering
        searchTerm: '',
        sortBy: 'date_found',
        sortAsc: false,
        
        // Pagination settings
        currentPage: 1,
        perPage: 5,
         modalEditShow: false,  
    editItemId: null,
    editItemName: '',
    editItemDescription: '',
    editRoomFound: '',
    editDateFound: '',
    editItemImage: '',
    editItemStatus: 'unclaimed',
    editClaimedByStudentNumber: '',
    editClaimedByName: '',
    editDateClaimed: '',
    selectedLostItems: [],
selectAll: false,
modalClaimShow: false,
claimItem: null,
claimStudentNumber: '',
claimStudentName: '',
        
        // Methods for fetching and processing lost items
        fetchLostItems() {
            fetch('get-table-data.php?get_data=lost_items')
                .then(response => response.json())
                .then(data => {
                    this.lostItems = data;
                    this.applyFilters();
                })
                .catch(error => {
                    console.error('Error fetching lost items:', error);
                });
        },
        
        // Filter and sort items
        applyFilters() {
            this.currentPage = 1; // Reset to first page when filters change
            this.filteredItems = this.getFilteredItems();
        },
        
        getFilteredItems() {
            // Filter by search term
            let result = this.lostItems;
            
            if (this.searchTerm) {
                const term = this.searchTerm.toLowerCase();
                result = result.filter(item => 
                    item.item_name.toLowerCase().includes(term) ||
                    item.description.toLowerCase().includes(term) ||
                    item.room_found?.toLowerCase().includes(term) ||
                    item.status.toLowerCase().includes(term)
                );
            }
            
            // Sort results
            result = result.sort((a, b) => {
               //Sort unclaimed at the top
                const aClaimed = a.date_claimed !==null;
                const bClaimed = b.date_claimed !==null;

                if (aClaimed !== bClaimed) {
                    return aClaimed ? 1 : -1; // Unclaimed first
                }
            
            //If both have claimed status, normal sorting (date claimed)
            let valA = a[this.sortBy];
            let valB = b[this.sortBy];

            //Date Handler
            if (this.sortBy === 'date_found' || this.sortBy === 'date_claimed') {
               valA = valA ? new Date(valA) : new Date(0);
               valB = valB ? new Date(valB) : new Date(0);
            }

            //Compare values
            if(valA < valB) return this.sortAsc ? -1 : 1;
            if(valA > valB) return this.sortAsc ? 1 : -1;
            return 0;

            });
            return result;
        },
        
        // Sort items
        setSort(column) {
            if (this.sortBy === column) {
                this.sortAsc = !this.sortAsc;
            } else {
                this.sortBy = column;
                this.sortAsc = true;
            }
            this.applyFilters();
        },
        
        // Computed properties
        get filteredItems() {
            return this.getFilteredItems();
        },
        
        get paginatedItems() {
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            return this.filteredItems.slice(start, end);
        },
        
        get totalPages() {
            return Math.ceil(this.filteredItems.length / this.perPage);
        },
        
        // Pagination methods
        changePage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
            }
        },
        
        getPaginationRange() {
            const range = [];
            const maxVisiblePages = 5;
            
            if (this.totalPages <= maxVisiblePages) {
                // Show all pages if there are only a few
                for (let i = 1; i <= this.totalPages; i++) {
                    range.push(i);
                }
            } else {
                // Calculate range with current page in the middle when possible
                let start = Math.max(1, this.currentPage - Math.floor(maxVisiblePages / 2));
                let end = start + maxVisiblePages - 1;
                
                // Adjust if end exceeds total pages
                if (end > this.totalPages) {
                    end = this.totalPages;
                    start = Math.max(1, end - maxVisiblePages + 1);
                }
                
                for (let i = start; i <= end; i++) {
                    range.push(i);
                }
            }
            
            return range;
        },
            
            // Handle form submission for adding new item
            submitAddItemForm(event) {
        const formData = new FormData(event.target);

        fetch('databases/upload-item.php', {
            method: 'POST',
            body: formData // FormData automatically sets the correct content type
        })
        .then(response => response.text())
        .then(text => {
            console.log('Server response:', text);
            try {
                const response = JSON.parse(text);
                if (response.success) {
                    this.modalShow = false;
                    this.fetchLostItems(); // Refresh the list after adding
                    event.target.reset(); // Clear the form

                    // Set alert message and type
                    this.alertMessage = 'Item successfully added!';
                    this.alertType = 'success';

                    // Hide the alert after 3 seconds
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    alert('Failed to upload item: ' + response.message);
                }
            } catch (e) {
                console.error('Error parsing response:', e);
                if (text.includes('Error uploading file')) {
                    alert('Error uploading file. Please check file permissions and directory access.');
                } else {
                    alert('Server returned an invalid response');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred during submission');
        });
    },
            // Toggle item status with student info collection
            toggleStatus(item) {
    if (item.status === 'unclaimed') {
        this.claimItem = item; // Store the item being claimed
        this.modalClaimShow = true; // Show the claim modal
    } else {
        if (confirm('Mark this item as unclaimed?')) {
            this.updateItemStatus(item, 'unclaimed');
        }
    }
},
            
            // Update item status with optional student info
            updateItemStatus(item, newStatus, studentNumber = null, studentName = null) {
    const formData = new FormData();
    formData.append('id', item.id);
    formData.append('status', newStatus);
    if (studentNumber) formData.append('student_number', studentNumber);
    if (studentName) formData.append('student_name', studentName);

    fetch('databases/update-item-status.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.ok) {
            // Update local state
            item.status = newStatus;
            if (newStatus === 'claimed') {
                item.date_claimed = new Date().toISOString().split('T')[0];
                item.claimed_by_student_number = studentNumber;
                item.claimed_by_name = studentName;

                // Set success alert message
                this.alertMessage = 'Item successfully claimed!';
                this.alertType = 'success';

                // Reset the input fields
                this.claimStudentNumber = '';
                this.claimStudentName = '';

                // Hide the alert after 3 seconds
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            } else {
                item.date_claimed = null;
                item.claimed_by_student_number = null;
                item.claimed_by_name = null;
            }
            this.modalClaimShow = false; // Close the modal after confirming
        } else {
            alert('Failed to update status');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
},

            // Method to open edit modal and populate with item data
    openEditModal(item) {
        this.editItemId = item.id;
        this.editItemName = item.item_name;
        this.editItemDescription = item.description;
        this.editRoomFound = item.room_found;
        this.editDateFound = item.date_found;
        this.editItemImage = item.image_path;
        this.editItemStatus = item.status;
        this.editClaimedByStudentNumber = item.claimed_by_student_number || '';
        this.editClaimedByName = item.claimed_by_name || '';
        this.editDateClaimed = item.date_claimed || '';
        this.modalEditShow = true;
    },
    
    // Method to handle form submission for editing item
    submitEditItemForm(event) {
        const formData = new FormData(event.target);
        
        fetch('databases/update-item.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                this.modalEditShow = false;
                this.fetchLostItems(); // Refresh the list after editing
            } else {
                alert('Failed to update item: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred during submission');
        });
    },

    // Method to delete an item
deleteItem(item) {
    if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
        fetch('databases/delete-item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: item })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.fetchLostItems(); // Refresh the list after deletion
            } else {
                alert('Failed to delete item: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the item');
        });
    }
},

toggleAll() {
    if (this.selectAll) {
        let filtered = this.filteredItems.filter(item =>
            item.item_name.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
            item.description.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
            item.id.toString().includes(this.searchTerm)
        );

        let ids = filtered.map(i => i.id);
        this.selectedLostItems = [...new Set([...this.selectedLostItems, ...ids])];
    } else {
        let filtered = this.filteredItems.filter(item =>
            item.item_name.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
            item.description.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
            item.id.toString().includes(this.searchTerm)
        ).map(i => i.id);

        this.selectedLostItems = this.selectedLostItems.filter(id => !filtered.includes(id));
    }
},

toggleSelection(id) {
    if (this.selectedLostItems.includes(id)) {
        this.selectedLostItems = this.selectedLostItems.filter(i => i !== id);
    } else {
        this.selectedLostItems.push(id);
    }
},

deleteSelectedItems() {
    if (confirm('Are you sure you want to delete the selected items? This action cannot be undone.')) {
        fetch('databases/delete-item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ ids: this.selectedLostItems })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.fetchLostItems(); // Refresh the list after deletion
                this.selectedLostItems = []; // Clear the selection
                this.selectAll = false; // Reset the 'Select All' checkbox
            } else {
                alert('Failed to delete items: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the items');
        });
    }
},


        }" x-init="fetchLostItems()"x-cloak>

        <!-- Darkening Effect -->
        <div class="fixed inset-0 bg-black bg-opacity-50 z-10"
            x-show="modalShow || modalEditShow || modalClaimShow || alertMessage">
        </div>
        <!-- Main Layout (gets blurred when modal opens) -->
        <div class="flex h-screen w-full"
            :class="(modalShow || modalEditShow ||  modalClaimShow || alertMessage ) ? 'filter blur-sm pointer-events-none' : ''">

            <!-- Sidebar -->
            <?php include 'templates/sidebar.php'; ?>

            <!-- Content Area -->
            <div class="w-full duration-500" :class="open ? 'ml-64' : 'ml-24'" x-cloak>

                <!-- Header -->
                <?php include 'templates/header.php'; ?>

                <!-- Main Content -->
                <div class="flex flex-col w-full px-10 mt-10">

                    <div>
                        <h1 class="font-bold text-gray-800 text-3xl my-4">Lost & Found Items</h1>
                    </div>

                    <!-- Add this just before your lost items table -->
                    <div class="rounded-md p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-tableShadow mt-5">
                        <!-- Search and Controls Row -->
                        <div class="flex items-center justify-between gap-4 mb-4">
                            <div class="flex items-center gap-4">
                                <div class="relative flex items-center">
                                    <input type="text" class="border shadow-lg p-1 rounded-full pl-8 border focus:border-dashColor outline-none"
                                        id="searchLostItems" x-model="searchTerm" @input="applyFilters" placeholder="Search...">
                                    <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-2 text-slate-400 text-sm"></i>
                                </div>
                                <div>
                                    <label for="perPage">Show:</label>
                                    <select x-model="perPage" @change="applyFilters()">
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="20">20</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <button class="flex gap-2 items-center justify-center w-28 py-2 bg-orange-600 hover:bg-orange-500 duration-500 text-white font-semibold text-sm px-4 shadow-lg rounded" onclick="exportLostItemsToExcel()">
                                    <i class="fa-solid fa-cloud-arrow-down"></i>
                                    <span>Export</span>
                                </button>
                                <button @click="modalShow = true" class="flex gap-2 items-center justify-center py-2 bg-blue-600 hover:bg-blue-700 duration-500 text-white font-semibold text-sm px-4 shadow-lg rounded">
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Add Item</span>
                                </button>
                            </div>
                        </div>

                        <!-- Lost & Found Table -->
                        <table class="w-full" id="lostItemsTable">
                            <thead class="text-black text-xs border-b border-gray-300">
                                <tr>
                                    <th class="p-2">
                                        <input type="checkbox" x-model="selectAll" @change="toggleAll">
                                    </th>
                                    <th class="p-2">IMAGE</th>
                                    <th class="p-2 cursor-pointer relative group" @click="setSort('item_name')">
                                        <span>ITEM NAME</span>
                                        <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                            :class="{
                        'fa-arrow-down': sortBy !== 'item_name' || (sortBy === 'item_name' && sortAsc), 
                        'fa-arrow-up': sortBy === 'item_name' && !sortAsc
                    }"></i>
                                    </th>
                                    <th class="p-2">DESCRIPTION</th>
                                    <th class="p-2">ROOM FOUND</th>
                                    <th class="p-2 cursor-pointer relative group" @click="setSort('date_found')">
                                        <span>DATE FOUND</span>
                                        <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                            :class="{
                        'fa-arrow-down': sortBy !== 'date_found' || (sortBy === 'date_found' && sortAsc), 
                        'fa-arrow-up': sortBy === 'date_found' && !sortAsc
                    }"></i>
                                    </th>
                                    <th class="p-2 cursor-pointer relative group" @click="setSort('status')">
                                        <span>STATUS</span>
                                        <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                            :class="{
                        'fa-arrow-down': sortBy !== 'status' || (sortBy === 'status' && sortAsc), 
                        'fa-arrow-up': sortBy === 'status' && !sortAsc
                    }"></i>
                                    </th>
                                    <th class="p-2">DATE CLAIMED</th>
                                    <th class="p-2">CLAIMED BY</th>
                                    <th class="p-2">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="paginatedItems.length === 0">
                                    <tr class="border-b border-gray-300 text-sm text-center">
                                        <td colspan="9" class="p-2 text-gray-500">No lost items found</td>
                                    </tr>
                                </template>

                                <template x-for="item in paginatedItems" :key="item.id">
                                    <tr :class="item.date_claimed ? 'bg-gray-100' : ''" class="border-b border-gray-300 text-sm text-center relative">
                                        <!-- Apply both opacity and text color changes to individual cells for claimed items -->
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''">
                                            <input type="checkbox" :value="item.id" @change="toggleSelection(item.id)" :checked="selectedLostItems.includes(item.id)">
                                        </td>

                                        <td class="p-2 flex items-center justify-center" :class="item.date_claimed ? 'opacity-75' : ''">
                                            <img :src="item.image_path || 'images/lost-items/no-image/no-image.png'"
                                                @error="$event.target.src = 'images/lost-items/no-image/no-image.png'"
                                                class="h-16 w-16 object-cover"
                                                alt="Item image">
                                        </td>
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''" x-text="item.item_name"></td>
                                        <td class="p-2 truncate" :class="item.date_claimed ? 'text-gray-500' : ''" x-text="item.description" :title="item.description"></td>
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''" x-text="item.room_found || 'N/A'"></td>
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''" x-text="item.date_found"></td>
                                        <td class="p-2" :class="item.date_claimed ? 'opacity-90' : ''">
                                            <span :class="item.status === 'claimed' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                class="px-2 py-1 rounded-full text-xs font-semibold" x-text="item.status"></span>
                                        </td>
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''" x-text="item.date_claimed || 'N/A'"></td>
                                        <td class="p-2" :class="item.date_claimed ? 'text-gray-500' : ''">
                                            <template x-if="item.claimed_by_name">
                                                <div>
                                                    <div x-text="item.claimed_by_student_number"></div>
                                                    <div x-text="item.claimed_by_name" class="text-sm"></div>
                                                </div>
                                            </template>
                                            <template x-if="!item.claimed_by_name">
                                                <span>N/A</span>
                                            </template>
                                        </td>
                                        <td class="p-2">
                                            <!-- No opacity or text-gray classes on this cell to ensure the buttons and dropdown remain fully visible -->
                                            <div class="flex justify-center items-center gap-2 relative" x-data="{ showMenu: false }">

                                                <!-- Claim/Unclaim button -->
                                                <button @click="toggleStatus(item)"
                                                    :class="item.status === 'claimed' ? 'bg-red-500 hover:bg-red-600' : 'bg-green-500 hover:bg-green-600'"
                                                    class="text-white px-3 py-1 rounded text-sm">
                                                    <span x-text="item.status === 'claimed' ? 'Unclaim' : 'Claim'"></span>
                                                </button>

                                                <!-- Ellipsis dropdown for more options -->
                                                <div class="relative">
                                                    <button @click="showMenu = !showMenu" class="text-gray-600 hover:text-black px-2">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>

                                                    <!-- Dropdown menu with z-index to ensure it appears above any background content -->
                                                    <div x-show="showMenu" @click.away="showMenu = false"
                                                        class="absolute right-0 mt-2 w-28 bg-white border border-gray-300 rounded shadow-md z-50">
                                                        <button @click="openEditModal(item)"
                                                            class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">
                                                            <i class="fa-solid fa-edit mr-1"></i> Edit
                                                        </button>
                                                        <button @click="deleteItem(item.id)"
                                                            class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100 text-red-600">
                                                            <i class="fa-solid fa-trash mr-1"></i> Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>

                        <!-- Pagination -->
                        <div class="flex justify-between items-center p-2 mt-4">
                            <!-- Showing Items Text -->
                            <span class="text-sm text-gray-600"
                                x-text="'Showing ' + (paginatedItems.length === 0 ? 0 : ((currentPage - 1) * perPage + 1)) + 
            ' to ' + (paginatedItems.length === 0 ? 0 : Math.min(currentPage * perPage, filteredItems.length)) + 
            ' of ' + filteredItems.length + ' entries'">
                            </span>

                            <div class="flex items-center gap-3">

                                <!-- Delete Selected Span -->
                                <div x-show="selectedLostItems.length > 0" class="flex items-center gap-3">
                                    <span x-text="selectedLostItems.length + ' record(s) selected'"></span>
                                    <button class="bg-red-600 text-white px-2 py-1 rounded" @click="deleteSelectedItems()">
                                        Delete Selected
                                    </button>
                                </div>
                                <!-- Pagination Controls -->
                                <div class="flex items-center space-x-1 text-sm">
                                    <button @click="changePage(currentPage - 1)"
                                        :disabled="currentPage === 1"
                                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                                        &lt;
                                    </button>

                                    <template x-for="page in getPaginationRange()" :key="page">
                                        <button @click="changePage(page)"
                                            class="px-3 py-1 rounded border transition"
                                            :class="{'bg-ueRed text-white font-bold': currentPage === page, 'bg-white text-gray-700': currentPage !== page}"
                                            x-text="page"></button>
                                    </template>

                                    <button @click="changePage(currentPage + 1)"
                                        :disabled="currentPage === totalPages"
                                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                                        &gt;
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Lost Item Modal (outside blur area) -->
        <div x-show="modalShow" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
            <div @click.away="modalShow = false"
                class="bg-white p-6 rounded-lg shadow-lg w-full max-w-md max-h-[80vh] overflow-y-auto space-y-4">
                <h2 class="text-xl font-bold mb-4">Report Lost Item</h2>

                <form action="databases/upload-item.php" method="POST" enctype="multipart/form-data" class="space-y-3" @submit.prevent="submitAddItemForm($event)">
                    <div class="space-y-1">
                        <label for="item_name" class="block text-sm font-medium text-gray-700">Item Name</label>
                        <input type="text" name="item_name" placeholder="Item Name" class="w-full border p-2 rounded" required>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea name="description" placeholder="Description" class="w-full border p-2 rounded" required></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="room_found" class="block text-sm font-medium text-gray-700">Room Found</label>
                        <input type="text" name="room_found" placeholder="Room Found" class="w-full border p-2 rounded" required>
                    </div>

                    <div class="space-y-1">
                        <label for="date_found" class="block text-sm font-medium text-gray-700">Date</label>
                        <input type="date" name="date_found" class="w-full border p-2 rounded" required>
                    </div>

                    <div class="space-y-1">
                        <label for="image" class="block text-sm font-medium text-gray-700">Image</label>
                        <input type="file" name="image" class="w-full">
                    </div>

                    <div class="space-y-1">
                        <label for="statusSelect" class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" id="statusSelect" class="w-full border p-2 rounded" required>
                            <option value="unclaimed">Unclaimed</option>
                            <option value="claimed">Claimed</option>
                        </select>
                    </div>

                    <div id="claimerFields" class="hidden space-y-2">
                        <input type="text" name="claimed_by_student_number" placeholder="Student Number" class="w-full border p-2 rounded">
                        <input type="text" name="claimed_by_name" placeholder="Student Name" class="w-full border p-2 rounded">
                    </div>

                    <div class="flex justify-end space-x-2">
                        <button type="button" @click="modalShow = false" class="px-4 py-2 bg-gray-400 text-white rounded">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Lost Item Modal -->
        <div x-show="modalEditShow" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
            <div @click.away="modalEditShow = false" class="bg-white p-6 rounded-lg shadow-lg space-y-4 w-full max-w-md">
                <h2 class="text-xl font-bold mb-4">Edit Lost Item</h2>

                <form action="databases/update-item.php" method="POST" enctype="multipart/form-data" class="space-y-4" @submit.prevent="submitEditItemForm($event)">
                    <input type="hidden" name="id" x-model="editItemId">
                    <input type="text" name="item_name" x-model="editItemName" placeholder="Item Name" class="w-full border p-2 rounded" required>
                    <textarea name="description" x-model="editItemDescription" placeholder="Description" class="w-full border p-2 rounded" required></textarea>
                    <input type="text" name="room_found" x-model="editRoomFound" placeholder="Room Found" class="w-full border p-2 rounded" required>
                    <input type="date" name="date_found" x-model="editDateFound" class="w-full border p-2 rounded" required>

                    <div class="flex items-center gap-2">
                        <div class="w-24 h-24 border">
                            <img :src="editItemImage || 'images/lost-items/no-image/no-image.png'"
                                @error="$event.target.src = 'images/lost-items/no-image/no-image.png'"
                                class="w-full h-full object-cover" alt="Current image">
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700">Update Image (optional)</label>
                            <input type="file" name="image" class="w-full">
                        </div>
                    </div>

                    <select name="status" id="editStatusSelect" x-model="editItemStatus" class="w-full border p-2 rounded" required>
                        <option value="unclaimed">Unclaimed</option>
                        <option value="claimed">Claimed</option>
                    </select>

                    <div x-show="editItemStatus === 'claimed'" class="space-y-2">
                        <input type="text" name="claimed_by_student_number" x-model="editClaimedByStudentNumber" placeholder="Student Number" class="w-full border p-2 rounded" :required="editItemStatus === 'claimed'">
                        <input type="text" name="claimed_by_name" x-model="editClaimedByName" placeholder="Student Name" class="w-full border p-2 rounded" :required="editItemStatus === 'claimed'">
                        <input type="date" name="date_claimed" x-model="editDateClaimed" class="w-full border p-2 rounded" :required="editItemStatus === 'claimed'">
                    </div>

                    <div class="flex justify-end space-x-2">
                        <button type="button" @click="modalEditShow = false" class="px-4 py-2 bg-gray-400 text-white rounded">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Claim Item Modal -->
        <div x-show="modalClaimShow" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
            <div @click.away="modalClaimShow = false; claimItem = null; claimStudentNumber = ''; claimStudentName = ''"
                class="bg-white p-6 rounded-lg shadow-lg space-y-4 w-full max-w-md">
                <h2 class="text-xl font-bold mb-4">Claim Item</h2>
                <form @submit.prevent="updateItemStatus(claimItem, 'claimed', claimStudentNumber, claimStudentName)">
                    <div class="space-y-1">
                        <label for="studentNumber">Student Number</label>
                        <input type="text" id="studentNumber" x-model="claimStudentNumber" placeholder="Enter student number" class="w-full border p-2 rounded" required>
                    </div>
                    <div class="space-y-1">
                        <label for="studentName">Student Name</label>
                        <input type="text" id="studentName" x-model="claimStudentName" placeholder="Enter student name" class="w-full border p-2 rounded" required>
                    </div>
                    <div class="flex justify-end space-x-2 mt-4">
                        <button type="button" @click="modalClaimShow = false; claimItem = null; claimStudentNumber = ''; claimStudentName = ''"
                            class="px-4 py-2 bg-gray-400 text-white rounded">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Claim</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Centered Alert Box with Check Icon for Success -->
        <div x-show="alertMessage"
            @click="alertMessage = '' "
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-75"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-75"
            class="fixed inset-0 flex items-center justify-center z-50">

            <div class="flex flex-col items-center gap-3 p-10 w-96 h-56 rounded-xl shadow-lg bg-white text-green-600"
                :class="alertType === 'success' ? 'text-green-600' : 'text-red-600'">

                <!-- Font Awesome Check Icon and Success Text -->
                <template x-if="alertType === 'success'">
                    <div class="flex flex-col items-center gap-2 ">
                        <i class="fa-regular fa-circle-check text-6xl animate-bounce"></i>
                        <span class="font-bold text-4xl">Success</span>
                    </div>
                </template>

                <!-- Alert Message -->
                <span class="text-lg font-semibold" x-text="alertMessage"></span>
            </div>
        </div>



        <script>
            // Show/hide claimer fields based on status selection
            document.getElementById('statusSelect').addEventListener('change', function() {
                const claimerFields = document.getElementById('claimerFields');
                if (this.value === 'claimed') {
                    claimerFields.classList.remove('hidden');
                    claimerFields.querySelectorAll('input').forEach(input => input.required = true);
                } else {
                    claimerFields.classList.add('hidden');
                    claimerFields.querySelectorAll('input').forEach(input => input.required = false);
                }
            });

            function exportLostItemsToExcel() {
                // Get the table
                const table = document.getElementById('lostItemsTable');

                // Create a workbook
                const wb = XLSX.utils.book_new();

                // Convert table to worksheet
                const ws = XLSX.utils.table_to_sheet(table);

                // Add worksheet to workbook
                XLSX.utils.book_append_sheet(wb, ws, 'Lost Items');

                // Generate file and trigger download
                XLSX.writeFile(wb, 'lost_items_report.xlsx');
            }
        </script>
    </div>
</body>

</html>