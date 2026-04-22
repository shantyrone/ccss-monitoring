<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipments</title>

    <!-- Styles -->
    <?php include "styles/styles.php"; ?>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Cloak Style -->
    <style>
        [x-cloak] {
            display: none;
        }
    </style>
</head>

<body>
    <div x-data="{

        showAvailableModal: false,
        showBorrowedModal: false,
        showDamagedModal: false,
        availableEquipment: [],
        borrowedEquipment: [],
        damagedEquipment: [],
        open: true,
        allItems: [],
        borrowedItems: [],
        selectedReturnItems: [],
        expandedItems: [],
        filteredItems: [],
        paginatedItems: [],
        selectedItems: [],
        showViewModal: false,
        viewModalData: null,
        traineeNames: [],
        searchTerm: '',
        statusFilter: 'all',
        sortBy: 'id',
        sortAsc: true,
        currentPage: 1,
        perPage: 10,
        selectAll: false,
        showAddModal: false,
        showEditModal: false,
        showBorrowModal: false,
        showReturnAllModal: false,
        showReturnIndividualModal: false,
        existingBorrowers: [],
        filteredBorrowers: [],
        showBorrowerDropdown: false,
        showDamageModal: false,
        damageModalData: null,
        damageAlertMessage: '',
        damageAlertType: 'success',
        showRestoreModal: false,
        archivedSortBy: 'archived_date',
        archivedSortAsc: false,
        borrowedSortBy: 'time_borrowed',
borrowedSortAsc: true,

        archivedItems: [],
        archivedFilteredItems: [],
        archivedPaginatedItems: [],
        archivedCurrentPage: 1,
        archivedPerPage: 10,
        archivedSearchTerm: '',
        archivedStatusFilter: 'all',
        showArchivedSection: false,
        activeTable: 'equipment',
        showTableDropdown: false,
        showTraineeDropdown: false,
traineeDropdownFor: '', // 'all' or 'individual'
traineeDropdownPosition: { top: 0, left: 0, width: 0 },
filteredTraineeNames: [],


        restoreModalData: {
            success: false,
            message: '',
            itemName: ''
        },

        setBorrowedSort(column) {
    if (this.borrowedSortBy === column) {
        this.borrowedSortAsc = !this.borrowedSortAsc;
    } else {
        this.borrowedSortBy = column;
        this.borrowedSortAsc = true;
    }
    this.applyBorrowedFilters();
},

showTraineeDropdownAll: false,
showTraineeDropdownIndividual: false,
filteredTraineeNamesAll: [],
filteredTraineeNamesIndividual: [],

// Add this method to filter trainee names
filterTraineeNames(searchTerm) {
    if (!searchTerm || searchTerm.trim() === '') {
        // Show all trainee names when search is empty
        this.filteredTraineeNamesAll = [...this.traineeNames];
        this.filteredTraineeNamesIndividual = [...this.traineeNames];
        return;
    }
    
    const term = searchTerm.toLowerCase().trim();
    
    // Filter trainee names based on search term
    this.filteredTraineeNamesAll = this.traineeNames.filter(name => 
        name.toLowerCase().includes(term)
    );
    
    this.filteredTraineeNamesIndividual = this.traineeNames.filter(name => 
        name.toLowerCase().includes(term)
    );
},

openTraineeDropdown(event, type) {
    this.traineeDropdownFor = type;
    this.showTraineeDropdown = true;
    
    // Get the input element's position
    const input = event.target;
    const rect = input.getBoundingClientRect();
    
    // Position dropdown below the input
    this.traineeDropdownPosition = {
        top: rect.bottom + window.scrollY + 5, // 5px gap
        left: rect.left + window.scrollX,
        width: rect.width
    };
    
    // Filter names based on current value
    this.filterTraineeNames();
},

// Initialize the filtered lists when fetching trainee names
// Modify your fetchTraineeNames method:
fetchTraineeNames() {
    fetch('get-table-data.php?get_data=trainee_names')
        .then(response => response.json())
        .then(data => {
            this.traineeNames = data;
            // Initialize filtered lists with all names
            this.filteredTraineeNamesAll = [...data];
            this.filteredTraineeNamesIndividual = [...data];
        })
        .catch(error => console.error('Error fetching trainee names:', error));
},

         todayStats: {
            borrowed: 0,
            returned: 0,
            total: 0
        },
        currentItem: {
            id: '',
            name: '',
            description: '',
            status: 'available'
        },
        borrowForm: {
            borrower_name: '',
            return_date: '',
            purpose: ''
        },

        fetchArchivedEquipment() {
            fetch('get-table-data.php?get_data=archived_equipment')
                .then(response => response.json())
                .then(data => {
                    this.archivedItems = data;
                    this.applyArchivedFilters();
                })
                .catch(error => console.error('Error fetching archived equipment:', error));
        },
        returnModalData: {
            transactionId: '',
            unreturnedCount: 0,
            equipmentNames: [],
            borrowerName: ''
        },
        equipmentSearch: '',
        filteredEquipment: [],
        selectedEquipment: [],
        showEquipmentDropdown: false,
        equipmentError: false,
        alertMessage: '',
        alertType: 'success',
        receivedByAll: '',
        receivedByIndividual: '',
        currentTransactionId: '',
        selectedItem: null,
        equipmentDescriptions: [],

        filterBorrowers() {
            const searchTerm = this.borrowForm.borrower_name.toLowerCase();
            this.filteredBorrowers = this.existingBorrowers.filter(borrower =>
                borrower.toLowerCase().includes(searchTerm)
            );
            this.showBorrowerDropdown = searchTerm.length > 0;
        },

        applyArchivedFilters() {
    let filtered = this.archivedItems.filter(item => {
        const searchTerm = this.archivedSearchTerm.toLowerCase();
        
        // If search term is empty, only apply status filter
        if (!searchTerm) {
            return this.archivedStatusFilter === 'all' || 
                   item.status.toLowerCase() === this.archivedStatusFilter.toLowerCase();
        }
        
        // Search across ALL fields using OR conditions
        const matchesName = item.name.toLowerCase().includes(searchTerm);
        const matchesDescription = item.description && item.description.toLowerCase().includes(searchTerm);
        const matchesStatus = item.status.toLowerCase().includes(searchTerm);
        
        // Check archived date - search through the full formatted date string
        let matchesDate = false;
        let matchesTime = false;
        
        if (item.archived_date) {
            // Format the date to a readable string for searching
            const formattedDate = this.formatDateForSearch(item.archived_date);
            
            // Search in the formatted date string
            matchesDate = formattedDate.toLowerCase().includes(searchTerm);
            
            // Also check direct time patterns
            matchesTime = this.matchesTimePattern(item.archived_date, searchTerm);
        }
        
        // Combine all search criteria with OR
        const matchesSearch = matchesName || matchesDescription || matchesStatus || matchesDate || matchesTime;
        
        // Apply status filter with AND
        const matchesStatusFilter = this.archivedStatusFilter === 'all' || 
                                   item.status.toLowerCase() === this.archivedStatusFilter.toLowerCase();
        
        return matchesSearch && matchesStatusFilter;
    });

    // Sorting logic (keep your existing sorting code)
    filtered.sort((a, b) => {
        let valueA, valueB;
        
        if (this.archivedSortBy === 'archived_date') {
            // Simple date comparison - handle missing dates
            try {
                valueA = a.archived_date ? new Date(a.archived_date) : 0;
                valueB = b.archived_date ? new Date(b.archived_date) : 0;
            } catch (e) {
                valueA = 0;
                valueB = 0;
            }
        } else if (this.archivedSortBy === 'status') {
            // For status, sort alphabetically
            valueA = a[this.archivedSortBy] || '';
            valueB = b[this.archivedSortBy] || '';
        } else {
            // For other columns (name, description)
            valueA = a[this.archivedSortBy] || '';
            valueB = b[this.archivedSortBy] || '';
            
            if (typeof valueA === 'string') {
                valueA = valueA.toLowerCase();
                valueB = valueB.toLowerCase();
            }
        }

        if (valueA < valueB) return this.archivedSortAsc ? -1 : 1;
        if (valueA > valueB) return this.archivedSortAsc ? 1 : -1;
        return 0;
    });

    this.archivedFilteredItems = filtered;
    this.updateArchivedPaginatedItems();
},

formatDateForSearch(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    
    // Format to a comprehensive string that includes everything
    const options = {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    };
    
    return date.toLocaleString('en-US', options);
},

     insertTimeSuggestion(suggestion) {
        this.archivedSearchTerm = suggestion;
        this.applyArchivedFilters();
    },

matchesTimeKeywords(dateString, searchTerm) {
    const timeKeywords = {
        'morning': [6, 12],    // 6AM-12PM
        'afternoon': [12, 18], // 12PM-6PM
        'evening': [18, 6],    // 6PM-6AM
        'night': [18, 6],      // 6PM-6AM (same as evening)
        'midnight': [0, 0],    // Around 12AM
        'noon': [12, 12],      // 12PM
        'dawn': [4, 7],        // 4AM-7AM
        'dusk': [18, 20],      // 6PM-8PM
    };
    
    // Try to match time keywords
    for (const [keyword, hours] of Object.entries(timeKeywords)) {
        if (searchTerm.includes(keyword)) {
            // Extract hour from date string
            const timeMatch = dateString.match(/(\d{1,2}):\d{2}/);
            if (timeMatch) {
                const hour = parseInt(timeMatch[1]);
                
                if (keyword === 'morning' || keyword === 'afternoon' || keyword === 'dawn' || keyword === 'dusk') {
                    return hour >= hours[0] && hour < hours[1];
                } else if (keyword === 'evening' || keyword === 'night') {
                    return hour >= hours[0] || hour < hours[1];
                } else if (keyword === 'midnight') {
                    return hour === 0 || hour === 24;
                } else if (keyword === 'noon') {
                    return hour === 12;
                }
            }
        }
    }
    
    return false;
},

// Add this helper method for date keyword matching
matchesTimePattern(dateString, searchTerm) {
    const date = new Date(dateString);
    
    // Extract time components
    const hours = date.getHours();
    const minutes = date.getMinutes();
    const seconds = date.getSeconds();
    
    // Format time in various ways for searching
    const timeFormats = [
        // 12-hour format with AM/PM
        date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }),
        date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }),
        
        // 24-hour format
        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`,
        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`,
        
        // With AM/PM explicitly
        `${hours % 12 || 12}:${minutes.toString().padStart(2, '0')} ${hours >= 12 ? 'PM' : 'AM'}`,
        `${hours % 12 || 12}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')} ${hours >= 12 ? 'PM' : 'AM'}`,
        
        // Individual components
        hours.toString(),
        minutes.toString(),
        seconds.toString(),
        `${hours % 12 || 12}`,
        
        // AM/PM alone
        hours >= 12 ? 'pm' : 'am',
        hours >= 12 ? 'PM' : 'AM',
        
        // Time keywords
        hours < 12 ? 'morning' : (hours < 17 ? 'afternoon' : (hours < 21 ? 'evening' : 'night'))
    ];
    
    // Check if search term matches any time format
    return timeFormats.some(format => 
        format.toLowerCase().includes(searchTerm.toLowerCase())
    );
},

        updateArchivedPaginatedItems() {
            const startIndex = (this.archivedCurrentPage - 1) * this.archivedPerPage;
            const endIndex = startIndex + this.archivedPerPage;
            this.archivedPaginatedItems = this.archivedFilteredItems.slice(startIndex, endIndex);
        },

        get archivedTotalPages() {
            return Math.ceil(this.archivedFilteredItems.length / this.archivedPerPage);
        },

        changeArchivedPage(page) {
            if (page >= 1 && page <= this.archivedTotalPages) {
                this.archivedCurrentPage = page;
                this.updateArchivedPaginatedItems();
            }
        },

        getArchivedPaginationRange() {
            const totalDisplayed = 5;
            const pages = [];
            let startPage = Math.max(1, this.archivedCurrentPage - Math.floor(totalDisplayed / 2));
            let endPage = Math.min(this.archivedTotalPages, startPage + totalDisplayed - 1);
            
            if (endPage - startPage + 1 < totalDisplayed) {
                startPage = Math.max(1, endPage - totalDisplayed + 1);
            }
            
            for (let i = startPage; i <= endPage; i++) {
                pages.push(i);
            }
            
            return pages;
        },

        

        unarchiveItem(item) {
            if (!confirm('Are you sure you want to restore this equipment?')) {
                return;
            }
            
            // Store the item data for the modal
            this.restoreModalData = {
                itemName: item.name,
                success: false,
                message: ''
            };
            
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'unarchive',
                    id: item.id
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.fetchArchivedEquipment(); // Refresh archived list
                    
                    this.restoreModalData.success = true;
                    this.restoreModalData.message = data.message || 'Equipment restored successfully!';
                } else {
                    this.restoreModalData.success = false;
                    this.restoreModalData.message = data.message || 'Error restoring equipment';
                }
                
                // Show the modal instead of alert
                this.showRestoreModal = true;
                
                // Auto-close after 3 seconds
                setTimeout(() => {
                    this.showRestoreModal = false;
                }, 3000);
            })
            .catch(error => {
                console.error('Error:', error);
                this.restoreModalData.success = false;
                this.restoreModalData.message = 'An error occurred while restoring equipment.';
                this.showRestoreModal = true;
                
                setTimeout(() => {
                    this.showRestoreModal = false;
                }, 3000);
            });
        },


        // Borrowed items pagination
        borrowedCurrentPage: 1,
        borrowedPerPage: 10,
        borrowedTotalPages: 0,
        paginatedBorrowedItems: [],
        borrowedSearchTerm: '',
        borrowedStartDate: new Date().toISOString().split('T')[0],
        borrowedEndDate: '',

        init() {
    this.fetchEquipment();
    this.fetchBorrowedItems();
    this.fetchTraineeNames();
    this.fetchEquipmentDescriptions();
    this.fetchExistingBorrowers();
    this.fetchTodayStats();
    this.fetchArchivedEquipment();
    
    // Show archived section if archived table is active
    if (this.activeTable === 'archived') {
        this.showArchivedSection = true;
    }
},

openAvailableModal() {
    this.showAvailableModal = true;
    this.fetchEquipmentByStatus('available');
},

openBorrowedModal() {
    this.showBorrowedModal = true;
    this.fetchEquipmentByStatus('borrowed');
},

openDamagedModal() {
    this.showDamagedModal = true;
    this.fetchEquipmentByStatus('damaged');
},

fetchEquipmentByStatus(status) {
    // Filter equipment based on status
    if (status === 'available') {
        this.availableEquipment = this.allItems.filter(item => item.status === 'available');
    } else if (status === 'borrowed') {
        this.borrowedEquipment = this.allItems.filter(item => item.status === 'borrowed');
    } else if (status === 'damaged') {
        this.damagedEquipment = this.allItems.filter(item => item.status === 'damaged');
    }
},
        fetchTodayStats() {
            fetch('get-table-data.php?get_data=today_equipment_stats')
                .then(response => response.json())
                .then(data => {
                    this.todayStats = {
                        borrowed: data.today_borrowed || 0,
                        returned: data.today_returned || 0,
                        total: data.total_borrowed_today || 0
                    };
                })
                .catch(error => console.error('Error fetching today stats:', error));
        },

        fetchExistingBorrowers() {
            fetch('get-table-data.php?get_data=existing_borrowers')
                .then(response => response.json())
                .then(data => {
                    this.existingBorrowers = data;
                })
                .catch(error => console.error('Error fetching existing borrowers:', error));
        },

        openViewModal(item) {
            this.viewModalData = {
                transactionId: item.borrow_transaction_id,
                borrowerName: item.borrower_name,
                timeBorrowed: this.formatDate(item.time_borrowed),
                timeReturned: item.time_returned ? this.formatDate(item.time_returned) : 'Not yet returned',
                equipmentList: item.equipment_names_array.map((name, index) => ({
                    name: name,
                    status: item.item_return_statuses_array[index] == 1 ? 'Returned' : 'Borrowed',
                    returnTime: item.item_return_times_array[index] ? this.formatDate(item.item_return_times_array[index]) : null,
                    receivedBy: item.item_received_by_array[index] || '--'
                })),
                totalItems: item.total_items,
                unreturnedCount: item.unreturned_count,
                status: item.fully_returned ? 'Fully Returned' : (item.partially_returned ? 'Partially Returned' : 'Borrowed')
            };
            this.showViewModal = true;
        },

        fetchEquipment() {
            // Fetch active equipment
            fetch('get-table-data.php?get_data=equipment')
                .then(response => response.json())
                .then(data => {
                    this.allItems = data;
                    this.applyFilters();
                })
                .catch(error => console.error('Error fetching equipment:', error));
            
            // Also fetch archived equipment if the archived section is visible or when initializing
            if (this.showArchivedSection || this.archivedItems.length === 0) {
                this.fetchArchivedEquipment();
            }
        },

fetchBorrowedItems() {
    fetch('get-table-data.php?get_data=borrowed_items')
        .then(response => response.json())
        .then(data => {
            
            this.borrowedItems = data;
            this.applyBorrowedFilters();
        })
        .catch(error => console.error('Error fetching borrowed items:', error));
},


        fetchTraineeNames() {
            fetch('get-table-data.php?get_data=trainee_names')
                .then(response => response.json())
                .then(data => {
                    this.traineeNames = data;
                })
                .catch(error => console.error('Error fetching trainee names:', error));
        },

        fetchEquipmentDescriptions() {
            fetch('get-table-data.php?get_data=equipment_descriptions')
                .then(response => response.json())
                .then(data => {
                    this.equipmentDescriptions = data;
                })
                .catch(error => console.error('Error fetching equipment descriptions:', error));
        },

        formatDate(dateString) {
            if (!dateString) return '--';
            const date = new Date(dateString);
            return date.toLocaleString();
        },

        setArchivedSort(column) {
            if (this.archivedSortBy === column) {
                this.archivedSortAsc = !this.archivedSortAsc;
            } else {
                this.archivedSortBy = column;
                this.archivedSortAsc = true;
            }
            this.applyArchivedFilters();
        },

        applyFilters() {
    let filtered = this.allItems.filter(item => {
        const searchTerm = this.searchTerm.toLowerCase();
        
        // If search term is empty, only apply status filter
        if (!searchTerm) {
            return this.statusFilter === 'all' || 
                   item.status.toLowerCase() === this.statusFilter.toLowerCase();
        }
        
        // Search across name, description, and status using OR conditions
        const matchesName = item.name.toLowerCase().includes(searchTerm);
        const matchesDescription = item.description && item.description.toLowerCase().includes(searchTerm);
        const matchesStatus = item.status.toLowerCase().includes(searchTerm);
        
        // Combine all search criteria with OR
        const matchesSearch = matchesName || matchesDescription || matchesStatus;
        
        // Apply status filter with AND
        const matchesStatusFilter = this.statusFilter === 'all' || 
                                   item.status.toLowerCase() === this.statusFilter.toLowerCase();
        
        return matchesSearch && matchesStatusFilter;
    });

    // Sorting logic (keep your existing sorting code)
    filtered.sort((a, b) => {
        let valueA = a[this.sortBy];
        let valueB = b[this.sortBy];

        if (typeof valueA === 'string') {
            valueA = valueA.toLowerCase();
            valueB = valueB.toLowerCase();
        }

        if (valueA < valueB) return this.sortAsc ? -1 : 1;
        if (valueA > valueB) return this.sortAsc ? 1 : -1;
        return 0;
    });

    this.filteredItems = filtered;
    this.updatePaginatedItems();
},

        updatePaginatedItems() {
            const startIndex = (this.currentPage - 1) * this.perPage;
            const endIndex = startIndex + this.perPage;
            this.paginatedItems = this.filteredItems.slice(startIndex, endIndex);
        },

        get totalPages() {
            return Math.ceil(this.filteredItems.length / this.perPage);
        },

        changePage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                this.updatePaginatedItems();
            }
        },

        getPaginationRange() {
            const totalDisplayed = 5;
            const pages = [];
            let startPage = Math.max(1, this.currentPage - Math.floor(totalDisplayed / 2));
            let endPage = Math.min(this.totalPages, startPage + totalDisplayed - 1);
            
            if (endPage - startPage + 1 < totalDisplayed) {
                startPage = Math.max(1, endPage - totalDisplayed + 1);
            }
            
            for (let i = startPage; i <= endPage; i++) {
                pages.push(i);
            }
            
            return pages;
        },

        setSort(column) {
            if (this.sortBy === column) {
                this.sortAsc = !this.sortAsc;
            } else {
                this.sortBy = column;
                this.sortAsc = true;
            }
            this.applyFilters();
        },

        toggleSelection(id) {
            const index = this.selectedItems.indexOf(id);
            if (index === -1) {
                this.selectedItems.push(id);
            } else {
                this.selectedItems.splice(index, 1);
            }
            this.selectAll = this.paginatedItems.length > 0 && this.paginatedItems.every(item => this.selectedItems.includes(item.id));
        },

        toggleReturnItem(borrowedItemId) {
    const index = this.selectedReturnItems.indexOf(borrowedItemId);
    if (index === -1) {
        this.selectedReturnItems.push(borrowedItemId);
    } else {
        this.selectedReturnItems.splice(index, 1);
    }
},

        toggleArchivedSection() {
    this.showArchivedSection = !this.showArchivedSection;
    
    // If showing the archived section, switch to archived table
    if (this.showArchivedSection) {
        this.activeTable = 'archived';
    }
    
    // If we don't have archived data yet, fetch it
    if (this.showArchivedSection && this.archivedItems.length === 0) {
        this.fetchArchivedEquipment();
    }
},


        toggleAll() {
            if (this.selectAll) {
                this.selectedItems = this.paginatedItems.map(item => item.id);
            } else {
                this.selectedItems = [];
            }
        },

        openAddModal() {
            this.currentItem = {
                id: '',
                name: '',
                description: '',
                status: 'available'
            };
            this.showAddModal = true;
        },

        openEditModal(item) {
            this.currentItem = { ...item };
            this.showEditModal = true;
        },

        openBorrowModal(item = null) {
            this.resetBorrowForm();
            
            if (item) {
                this.addSelectedEquipment(item);
            }
            
            this.filterEquipment();
            this.showEquipmentDropdown = true;
            this.showBorrowModal = true;
        },

        filterEquipment() {
            const searchTerm = this.equipmentSearch.toLowerCase();
            this.filteredEquipment = this.allItems
                .filter(item => item.status === 'available')
                .filter(item => item.name.toLowerCase().includes(searchTerm));
        },
        
        addSelectedEquipment(item) {
            if (!this.isEquipmentSelected(item)) {
                this.selectedEquipment.push(item);
            } else {
                this.removeSelectedEquipment(item);
            }
        },
        
        removeSelectedEquipment(item) {
            this.selectedEquipment = this.selectedEquipment.filter(i => i.id !== item.id);
        },
        
        isEquipmentSelected(item) {
            return this.selectedEquipment.some(i => i.id === item.id);
        },
        
        resetBorrowForm() {
            this.borrowForm = {
                borrower_name: '',
                return_date: new Date().toISOString().split('T')[0],
                purpose: ''
            };
            this.selectedEquipment = [];
            this.equipmentSearch = '';
            this.equipmentError = false;
        },

        addEquipment() {
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add',
                    equipment: this.currentItem
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Add equipment response:', data); // Debug log
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.showAddModal = false;

                    this.alertMessage = 'Equipment added successfully!';
                    this.alertType = 'success';

                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = 'Error adding equipment: ' + data.message;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while adding equipment.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        updateEquipment() {
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update',
                    equipment: this.currentItem
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Update equipment response:', data); // Debug log
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.showEditModal = false;
                    
                    this.alertMessage = 'Equipment updated successfully!';
                    this.alertType = 'success';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = 'Error updating equipment: ' + data.message;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while updating equipment.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        archiveItem(id) {
            if (!confirm('Are you sure you want to archive this equipment? Archived equipment will be hidden but not deleted.')) {
                return;
            }
            
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'archive',
                    id: id
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Archive equipment response:', data);
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.fetchBorrowedItems(); // Refresh borrowed items
                    
                    this.alertMessage = 'Equipment archived successfully!';
                    this.alertType = 'success';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = 'Error archiving equipment: ' + data.message;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while archiving equipment.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        archiveItem(id) {
            if (!confirm('Are you sure you want to archive this equipment? Archived equipment will be hidden but not deleted.')) {
                return;
            }
            
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'archive',
                    id: id
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Archive equipment response:', data);
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.fetchBorrowedItems(); // Refresh borrowed items
                    
                    this.alertMessage = 'Equipment archived successfully!';
                    this.alertType = 'success';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = 'Error archiving equipment: ' + data.message;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while archiving equipment.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        archiveSelectedItems() {
            if (this.selectedItems.length === 0) {
                this.alertMessage = 'No items selected';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
                return;
            }
            
            if (!confirm(`Are you sure you want to archive ${this.selectedItems.length} selected items? Archived equipment will be hidden but not deleted.`)) {
                return;
            }
            
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'archive_multiple',
                    ids: this.selectedItems
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Archive multiple response:', data);
                if (data.success) {
                    this.fetchEquipment(); // Refresh equipment list
                    this.fetchBorrowedItems(); // Refresh borrowed items
                    this.selectedItems = [];
                    this.selectAll = false;
                    
                    this.alertMessage = `Successfully archived ${data.archived_count || this.selectedItems.length} item(s)!`;
                    this.alertType = 'success';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = 'Error archiving selected items: ' + data.message;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while archiving selected items.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        toggleDamaged(item) {
            this.damageModalData = {
                id: item.id,
                name: item.name,
                currentStatus: item.status,
                newStatus: item.status === 'damaged' ? 'available' : 'damaged'
            };
            this.showDamageModal = true;
        },

        borrowEquipment() {
            console.log('Borrowing equipment:', this.selectedEquipment); // Debug log
            
            if (this.selectedEquipment.length === 0) {
                this.equipmentError = true;
                this.alertMessage = 'Please select at least one equipment item.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
                return;
            }

            if (!this.borrowForm.borrower_name) {
                this.alertMessage = 'Please enter the borrower name.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
                return;
            }

            const equipment_ids = this.selectedEquipment.map(item => item.id);

            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'borrow_multiple',
                    borrower_name: this.borrowForm.borrower_name,
                    equipment_ids: equipment_ids,
                    return_date: this.borrowForm.return_date || null,
                    purpose: this.borrowForm.purpose || null
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Borrow response:', data); // Debug log
                if (data.success) {
                    // Refresh all data from server
                    this.fetchEquipment();
                    this.fetchBorrowedItems();
                    this.fetchTodayStats(); // Refresh today's stats
                    this.showBorrowModal = false;

                    // Clear the form
                    this.resetBorrowForm();
                    
                    // Use the count from server response
                    const borrowedCount = data.borrowed_count || 0;
                    let message = `Successfully borrowed ${borrowedCount} item(s).`;
                    
                    if (data.unavailable_items && data.unavailable_items > 0) {
                        message += ` ${data.unavailable_items} item(s) were unavailable.`;
                    }
                    
                    this.alertMessage = message;
                    this.alertType = 'success';

                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = `Error: ${data.message}`;
                    this.alertType = 'error';
                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'An error occurred while processing the request.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
        },

        openReturnModal(item) {
            this.selectedItem = item;
            
            // Count how many items are not returned
            const unreturnedIndices = item.item_return_statuses_array
                .map((status, index) => status == '0' ? index : -1)
                .filter(index => index !== -1);
            
            const unreturnedCount = unreturnedIndices.length;
            const equipmentNames = unreturnedIndices.map(index => item.equipment_names_array[index]);
            
            console.log('Opening return modal:', {
                transactionId: item.borrow_transaction_id,
                unreturnedCount: unreturnedCount,
                equipmentNames: equipmentNames,
                borrowerName: item.borrower_name
            });
            
            // Store data for the modal
            this.returnModalData = {
                transactionId: item.borrow_transaction_id,
                unreturnedCount: unreturnedCount,
                equipmentNames: equipmentNames,
                borrowerName: item.borrower_name
            };
            
            if (unreturnedCount === 1) {
                // If only 1 item is unreturned, open return all modal directly
                this.currentTransactionId = item.borrow_transaction_id;
                this.receivedByAll = '';
                this.showReturnAllModal = true;
            } else {
                // If multiple items, open return individual modal
                this.selectedReturnItems = [];
                this.receivedByIndividual = '';
                this.showReturnIndividualModal = true;
            }
        },

        confirmToggleDamaged() {
            if (!this.damageModalData) return;
            
            fetch('equipment-actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update_status',
                    id: this.damageModalData.id,
                    status: this.damageModalData.newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.fetchEquipment();
                    this.showDamageModal = false;
                    
                    this.damageAlertMessage = `Equipment marked as ${this.damageModalData.newStatus === 'damaged' ? 'damaged' : 'available'}!`;
                    this.damageAlertType = 'success';
                    
                    setTimeout(() => {
                        this.damageAlertMessage = '';
                    }, 3000);
                } else {
                    this.damageAlertMessage = data.message || 'Error updating equipment status';
                    this.damageAlertType = 'error';
                    
                    setTimeout(() => {
                        this.damageAlertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.damageAlertMessage = 'An error occurred while updating equipment status.';
                this.damageAlertType = 'error';
                
                setTimeout(() => {
                    this.damageAlertMessage = '';
                }, 3000);
            });
        },

        confirmReturnAll() {
        if (!this.receivedByAll) {
            this.alertMessage = 'Please enter who received the equipment.';
            this.alertType = 'error';
            setTimeout(() => {
                this.alertMessage = '';
            }, 3000);
            return;
        }

        console.log('Returning transaction:', this.currentTransactionId); // Debug log

        fetch(`get-table-data.php?get_data=return_transaction&transaction_id=${this.currentTransactionId}&received_by=${encodeURIComponent(this.receivedByAll)}`)
            .then(response => response.json())
            .then(data => {
                console.log('Return all response:', data); // Debug log
                if (data.success) {
                    // Refresh all data from server
                    this.fetchEquipment();
                    this.fetchBorrowedItems();
                    this.fetchTodayStats(); // Refresh today's stats
                    this.showReturnAllModal = false;

                    // Use the count from server response
                    const returnedCount = data.returned_count || 0;
                    this.alertMessage = `Successfully returned ${returnedCount} item(s)!`;
                    this.alertType = 'success';

                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                } else {
                    this.alertMessage = `Error: ${data.message}`;
                    this.alertType = 'error';

                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'Failed to return equipment. Please try again.';
                this.alertType = 'error';

                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
            });
    },
    
    // Also update confirmReturnIndividual method similarly
    confirmReturnIndividual() {
        console.log('Selected items to return:', this.selectedReturnItems); // Debug log
        
        if (this.selectedReturnItems.length === 0) {
            this.alertMessage = 'Please select at least one item to return.';
            this.alertType = 'error';
            setTimeout(() => {
                this.alertMessage = '';
            }, 3000);
            return;
        }

        if (!this.receivedByIndividual) {
            this.alertMessage = 'Please enter who received the equipment.';
            this.alertType = 'error';
            setTimeout(() => {
                this.alertMessage = '';
            }, 3000);
            return;
        }

        let successCount = 0;
        let errorMessages = [];

        const processNext = (index) => {
            if (index >= this.selectedReturnItems.length) {
                // After all items are processed, refresh data
                this.fetchEquipment();
                this.fetchBorrowedItems();
                this.fetchTodayStats(); // Refresh today's stats
                
                // Show appropriate message
                if (errorMessages.length > 0) {
                    this.alertMessage = `${successCount} item(s) returned successfully. Some items failed: ${errorMessages.join(', ')}`;
                    this.alertType = 'error';
                } else {
                    this.alertMessage = `${successCount} item(s) returned successfully!`;
                    this.alertType = 'success';
                }

                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);

                this.showReturnIndividualModal = false;
                return;
            }

            const itemId = this.selectedReturnItems[index];
            console.log('Returning item:', itemId); // Debug log

            fetch(`get-table-data.php?get_data=return_equipment&borrowed_item_id=${itemId}&received_by=${encodeURIComponent(this.receivedByIndividual)}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Return item response:', data); // Debug log
                    if (data.success) {
                        successCount++;
                    } else {
                        errorMessages.push(data.message || 'Unknown error');
                    }
                    processNext(index + 1);
                })
                .catch(error => {
                    console.error('Error:', error);
                    errorMessages.push('Network error');
                    processNext(index + 1);
                });
        };

        processNext(0);
    },

    refreshCurrentTable() {
    if (this.activeTable === 'equipment') {
        this.fetchEquipment();
    } else if (this.activeTable === 'borrowed') {
        this.fetchBorrowedItems();
    } else if (this.activeTable === 'archived') {
        this.fetchArchivedEquipment();
    }
    this.fetchTodayStats(); // Always refresh stats
},
        
        confirmReturnIndividual() {
            console.log('Selected items to return:', this.selectedReturnItems); // Debug log
            
            if (this.selectedReturnItems.length === 0) {
                this.alertMessage = 'Please select at least one item to return.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
                return;
            }

            if (!this.receivedByIndividual) {
                this.alertMessage = 'Please enter who received the equipment.';
                this.alertType = 'error';
                setTimeout(() => {
                    this.alertMessage = '';
                }, 3000);
                return;
            }

            let successCount = 0;
            let errorMessages = [];

            const processNext = (index) => {
                if (index >= this.selectedReturnItems.length) {
                    // After all items are processed, refresh data
                    this.fetchEquipment();
                    this.fetchBorrowedItems();
                    
                    // Show appropriate message
                    if (errorMessages.length > 0) {
                        this.alertMessage = `${successCount} item(s) returned successfully. Some items failed: ${errorMessages.join(', ')}`;
                        this.alertType = 'error';
                    } else {
                        this.alertMessage = `${successCount} item(s) returned successfully!`;
                        this.alertType = 'success';
                    }

                    setTimeout(() => {
                        this.alertMessage = '';
                    }, 3000);

                    this.showReturnIndividualModal = false;
                    return;
                }

                const itemId = this.selectedReturnItems[index];
                console.log('Returning item:', itemId); // Debug log

                fetch(`get-table-data.php?get_data=return_equipment&borrowed_item_id=${itemId}&received_by=${encodeURIComponent(this.receivedByIndividual)}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log('Return item response:', data); // Debug log
                        if (data.success) {
                            successCount++;
                        } else {
                            errorMessages.push(data.message || 'Unknown error');
                        }
                        processNext(index + 1);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        errorMessages.push('Network error');
                        processNext(index + 1);
                    });
            };

            processNext(0);
        },

        applyBorrowedFilters() {
    const searchTerm = this.borrowedSearchTerm.toLowerCase();
    const startDate = this.borrowedStartDate ? new Date(this.borrowedStartDate) : null;
    const endDate = this.borrowedEndDate ? new Date(this.borrowedEndDate) : null;

    let filtered = this.borrowedItems.filter(item => {
        // Date filtering
        const borrowDate = new Date(item.time_borrowed);
        const matchesDateRange = (!startDate || borrowDate >= startDate) &&
                                (!endDate || borrowDate <= endDate);

        if (!searchTerm) {
            return matchesDateRange;
        }

        // Search across multiple fields
        
        // 1. Borrower name
        const matchesBorrower = item.borrower_name.toLowerCase().includes(searchTerm);
        
        // 2. Equipment names
        const matchesEquipment = item.equipment_names_array.some(equipment => 
            equipment.toLowerCase().includes(searchTerm)
        );
        
        // 3. Borrowed time in various formats
        const borrowedTimeFormats = this.getDateFormats(item.time_borrowed);
        const matchesBorrowedTime = borrowedTimeFormats.some(format => 
            format.toLowerCase().includes(searchTerm)
        );
        
        // 4. Received times (for returned items)
        let matchesReceivedTimes = false;
        item.item_return_times_array.forEach((returnTime, index) => {
            if (item.item_return_statuses_array[index] == 1 && returnTime) {
                const receivedTimeFormats = this.getDateFormats(returnTime);
                if (receivedTimeFormats.some(format => format.toLowerCase().includes(searchTerm))) {
                    matchesReceivedTimes = true;
                }
            }
        });
        
        // 5. Received by names
        let matchesReceivedBy = false;
        item.item_received_by_array.forEach((receiver, index) => {
            if (item.item_return_statuses_array[index] == 1 && receiver) {
                if (receiver.toLowerCase().includes(searchTerm)) {
                    matchesReceivedBy = true;
                }
            }
        });

        // 6. Status text
        let statusText = '';
        if (item.fully_returned) statusText = 'fully returned';
        else if (item.partially_returned) statusText = 'partially returned';
        else statusText = 'borrowed';
        const matchesStatus = statusText.includes(searchTerm);

        // Combine all search criteria with OR
        const matchesSearch = matchesBorrower || matchesEquipment || matchesBorrowedTime || 
                            matchesReceivedTimes || matchesReceivedBy || matchesStatus;

        return matchesSearch && matchesDateRange;
    });

    // Apply sorting
    filtered.sort((a, b) => {
        let valueA, valueB;
        
        if (this.borrowedSortBy === 'time_borrowed' || this.borrowedSortBy === 'time_returned') {
            // For date columns, compare Date objects
            if (this.borrowedSortBy === 'time_borrowed') {
                valueA = new Date(a.time_borrowed);
                valueB = new Date(b.time_borrowed);
            } else {
                // For time_returned, we need to consider the latest return time
                const aReturnTimes = a.item_return_times_array.filter(time => time);
                const bReturnTimes = b.item_return_times_array.filter(time => time);
                
                if (aReturnTimes.length > 0 && bReturnTimes.length > 0) {
                    const aLatest = new Date(Math.max(...aReturnTimes.map(t => new Date(t))));
                    const bLatest = new Date(Math.max(...bReturnTimes.map(t => new Date(t))));
                    valueA = aLatest;
                    valueB = bLatest;
                } else if (aReturnTimes.length > 0) {
                    valueA = new Date(Math.max(...aReturnTimes.map(t => new Date(t))));
                    valueB = 0;
                } else if (bReturnTimes.length > 0) {
                    valueA = 0;
                    valueB = new Date(Math.max(...bReturnTimes.map(t => new Date(t))));
                } else {
                    valueA = 0;
                    valueB = 0;
                }
            }
        } else if (this.borrowedSortBy === 'received_by') {
            // For received_by, get the first receiver name
            const aReceiver = a.item_received_by_array.find(receiver => receiver) || '';
            const bReceiver = b.item_received_by_array.find(receiver => receiver) || '';
            valueA = aReceiver.toLowerCase();
            valueB = bReceiver.toLowerCase();
        } else if (this.borrowedSortBy === 'fully_returned') {
            // Sort by status: Borrowed < Partially Returned < Fully Returned
            const statusOrder = {
                'borrowed': 0,
                'partially_returned': 1,
                'fully_returned': 2
            };
            
            let aStatus = 'borrowed';
            if (a.fully_returned) aStatus = 'fully_returned';
            else if (a.partially_returned) aStatus = 'partially_returned';
            
            let bStatus = 'borrowed';
            if (b.fully_returned) bStatus = 'fully_returned';
            else if (b.partially_returned) bStatus = 'partially_returned';
            
            valueA = statusOrder[aStatus];
            valueB = statusOrder[bStatus];
        } else {
            // For other columns (borrower_name)
            valueA = a[this.borrowedSortBy] || '';
            valueB = b[this.borrowedSortBy] || '';
            
            if (typeof valueA === 'string') {
                valueA = valueA.toLowerCase();
                valueB = valueB.toLowerCase();
            }
        }

        if (valueA < valueB) return this.borrowedSortAsc ? -1 : 1;
        if (valueA > valueB) return this.borrowedSortAsc ? 1 : -1;
        return 0;
    });

    this.borrowedTotalPages = Math.ceil(filtered.length / this.borrowedPerPage);
    this.updateBorrowedPaginatedItems(filtered);
},

getDateFormats(dateString) {
    if (!dateString) return [];
    
    const date = new Date(dateString);
    const formats = [];
    
    // Add the formatted date from formatDate method
    formats.push(this.formatDate(dateString));
    
    // Add various date/time formats for searching
    
    // Month/Day/Year formats
    const month = date.getMonth() + 1;
    const day = date.getDate();
    const year = date.getFullYear();
    const shortYear = year.toString().slice(-2);
    
    formats.push(`${month}/${day}/${year}`);
    formats.push(`${month}/${day}/${shortYear}`);
    formats.push(`${month}-${day}-${year}`);
    formats.push(`${month}-${day}-${shortYear}`);
    
    // Month names
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                       'July', 'August', 'September', 'October', 'November', 'December'];
    const shortMonthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                           'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    formats.push(monthNames[date.getMonth()]);
    formats.push(shortMonthNames[date.getMonth()]);
    
    // Time formats
    let hours = date.getHours();
    const minutes = date.getMinutes().toString().padStart(2, '0');
    const seconds = date.getSeconds().toString().padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    
    // 12-hour format
    hours = hours % 12 || 12;
    const hour12 = hours.toString().padStart(2, '0');
    
    formats.push(`${hour12}:${minutes} ${ampm}`);
    formats.push(`${hour12}:${minutes}:${seconds} ${ampm}`);
    
    // 24-hour format
    const hour24 = date.getHours().toString().padStart(2, '0');
    formats.push(`${hour24}:${minutes}`);
    formats.push(`${hour24}:${minutes}:${seconds}`);
    
    // Individual components for searching
    formats.push(hour12); // 12-hour hour
    formats.push(hour24); // 24-hour hour
    formats.push(minutes);
    formats.push(seconds);
    formats.push(ampm.toLowerCase());
    formats.push(ampm);
    
    // Date without time
    formats.push(date.toLocaleDateString());
    
    return formats;
},

        updateBorrowedPaginatedItems(filteredItems = this.borrowedItems) {
            const startIndex = (this.borrowedCurrentPage - 1) * this.borrowedPerPage;
            const endIndex = startIndex + this.borrowedPerPage;
            this.paginatedBorrowedItems = filteredItems.slice(startIndex, endIndex);
        },

        getBorrowedPaginationRange() {
            const totalDisplayed = 5;
            const pages = [];
            let startPage = Math.max(1, this.borrowedCurrentPage - Math.floor(totalDisplayed / 2));
            let endPage = Math.min(this.borrowedTotalPages, startPage + totalDisplayed - 1);

            if (endPage - startPage + 1 < totalDisplayed) {
                startPage = Math.max(1, endPage - totalDisplayed + 1);
            }

            for (let i = startPage; i <= endPage; i++) {
                pages.push(i);
            }

            return pages;
        },

        changeBorrowedPage(page) {
            if (page >= 1 && page <= this.borrowedTotalPages) {
                this.borrowedCurrentPage = page;
                this.applyBorrowedFilters();
            }
        }
    }" x-cloak>

        <!-- Main Layout -->
        <div class="flex h-screen w-full">

            <!-- Sidebar -->
            <?php include 'templates/sidebar.php'; ?>

            <!-- Content Area -->
            
<div class="w-full duration-500 transition-all" x-bind:class="open ? 'ml-72' : 'ml-24'">

                <!-- Header -->
                <?php include 'templates/header.php'; ?>

                <!-- Main Content -->
                <div class="flex flex-col w-full px-10 mt-10">

                    <div class="container mx-auto px-4 py-6">
                        
<div class="flex flex-col gap-4 mb-8">
    


    <!-- Stats Cards Row -->
<div class="grid grid-cols-1 gap-4 mb-6">
    <!-- Total Equipment Card - Simplified Design -->
    <div class="bg-gradient-to-br from-purple-50 via-white to-purple-50 border border-purple-100 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
        <!-- Header Section -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-2 rounded-xl shadow-sm">
                        <i class="fa-solid fa-boxes-stacked text-white text-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-purple-500 uppercase tracking-wide">Total Equipment</p>
                        <div class="flex items-baseline mt-1">
                            <span class="text-4xl font-bold bg-gradient-to-r from-purple-700 to-purple-900 bg-clip-text text-transparent"
                                x-text="allItems.length"></span>
                            <span class="text-sm text-purple-600 ml-3">items in inventory</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Icon Decoration -->
            <div class="bg-gradient-to-br from-purple-100 to-purple-200 p-4 rounded-xl shadow-inner">
                <i class="fa-solid fa-chart-line text-purple-600 text-2xl"></i>
            </div>
        </div>
        
        <!-- Detailed Status Distribution -->
        <div class="mt-6">
            <div class="grid grid-cols-3 gap-4">
                <!-- Available Card -->
                <div class="bg-gradient-to-b from-white to-green-50 border border-green-100 rounded-xl p-4 shadow-sm hover:shadow-md transition-shadow duration-200 cursor-pointer hover:scale-105 transition-transform duration-200"
                     @click="openAvailableModal()">
                    <div class="flex flex-col items-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-green-100 to-green-200 rounded-full flex items-center justify-center mb-3">
                            <i class="fa-solid fa-check-circle text-green-600 text-2xl"></i>
                        </div>
                        <div class="text-center">
                            <div class="text-xs text-green-600 font-medium uppercase tracking-wide mb-1">Available</div>
                            <div class="text-2xl font-bold text-green-800"
                                 x-text="allItems.filter(item => item.status === 'available').length"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Borrowed Card -->
                <div class="bg-gradient-to-b from-white to-blue-50 border border-blue-100 rounded-xl p-4 shadow-sm hover:shadow-md transition-shadow duration-200 cursor-pointer hover:scale-105 transition-transform duration-200"
                     @click="openBorrowedModal()">
                    <div class="flex flex-col items-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mb-3">
                            <i class="fa-solid fa-hand-holding text-blue-600 text-2xl"></i>
                        </div>
                        <div class="text-center">
                            <div class="text-xs text-blue-600 font-medium uppercase tracking-wide mb-1">Borrowed</div>
                            <div class="text-2xl font-bold text-blue-800"
                                 x-text="allItems.filter(item => item.status === 'borrowed').length"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Damaged Card -->
                <div class="bg-gradient-to-b from-white to-red-50 border border-red-100 rounded-xl p-4 shadow-sm hover:shadow-md transition-shadow duration-200 cursor-pointer hover:scale-105 transition-transform duration-200"
                     @click="openDamagedModal()">
                    <div class="flex flex-col items-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-red-100 to-red-200 rounded-full flex items-center justify-center mb-3">
                            <i class="fa-solid fa-triangle-exclamation text-red-600 text-2xl"></i>
                        </div>
                        <div class="text-center">
                            <div class="text-xs text-red-600 font-medium uppercase tracking-wide mb-1">Damaged</div>
                            <div class="text-2xl font-bold text-red-800"
                                 x-text="allItems.filter(item => item.status === 'damaged').length"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Table Selection Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div class="relative" x-data="{ dropdownOpen: false }">
            <!-- Dropdown Button -->
            <button @click="dropdownOpen = !dropdownOpen" 
                    @click.away="dropdownOpen = false"
                    class="flex items-center gap-3 bg-white border border-gray-300 rounded-lg px-4 py-3 shadow-sm hover:shadow-md transition-shadow duration-200 w-full md:w-64">
                <div class="flex items-center justify-between w-full">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-8 h-8 rounded-full bg-blue-100">
                            <i class="fa-solid" 
                               :class="{
                                   'fa-boxes-stacked text-blue-600': activeTable === 'equipment',
                                   'fa-hand-holding text-green-600': activeTable === 'borrowed',
                                   'fa-archive text-amber-600': activeTable === 'archived'
                               }"></i>
                        </div>
                        <span class="font-semibold text-gray-800" x-text="
                            activeTable === 'equipment' ? 'Equipment Table' :
                            activeTable === 'borrowed' ? 'Borrowed Table' :
                            'Archived Table'
                        "></span>
                    </div>
                    <i class="fa-solid fa-chevron-down text-gray-500 transition-transform duration-200"
                       :class="{'rotate-180': dropdownOpen}"></i>
                </div>
            </button>
            
            <!-- Dropdown Menu -->
            <div x-show="dropdownOpen" 
                 x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-75"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute z-10 mt-1 w-full md:w-64 bg-white border border-gray-200 rounded-lg shadow-lg">
                <div class="py-1">
                    <!-- Equipment Table Option -->
                    <button @click="activeTable = 'equipment'; dropdownOpen = false"
                            class="flex items-center gap-3 w-full px-4 py-3 hover:bg-blue-50 transition-colors duration-150"
                            :class="{'bg-blue-50': activeTable === 'equipment'}">
                        <div class="flex items-center justify-center w-8 h-8 rounded-full bg-blue-100">
                            <i class="fa-solid fa-boxes-stacked text-blue-600"></i>
                        </div>
                        <div class="text-left">
                            <span class="font-medium text-gray-800">Equipment Table</span>
                            <p class="text-xs text-gray-500">Manage available equipment</p>
                        </div>
                        <i class="fa-solid fa-check text-blue-600 ml-auto" 
                           x-show="activeTable === 'equipment'"></i>
                    </button>
                    
                    <!-- Borrowed Table Option -->
                    <button @click="activeTable = 'borrowed'; dropdownOpen = false"
                            class="flex items-center gap-3 w-full px-4 py-3 hover:bg-green-50 transition-colors duration-150 border-t border-gray-100"
                            :class="{'bg-green-50': activeTable === 'borrowed'}">
                        <div class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100">
                            <i class="fa-solid fa-hand-holding text-green-600"></i>
                        </div>
                        <div class="text-left">
                            <span class="font-medium text-gray-800">Borrowed Table</span>
                            <p class="text-xs text-gray-500">View borrowed equipment</p>
                        </div>
                        <i class="fa-solid fa-check text-green-600 ml-auto" 
                           x-show="activeTable === 'borrowed'"></i>
                    </button>
                    
                    <!-- Archived Table Option -->
                    <button @click="activeTable = 'archived'; dropdownOpen = false"
                            class="flex items-center gap-3 w-full px-4 py-3 hover:bg-amber-50 transition-colors duration-150 border-t border-gray-100"
                            :class="{'bg-amber-50': activeTable === 'archived'}">
                        <div class="flex items-center justify-center w-8 h-8 rounded-full bg-amber-100">
                            <i class="fa-solid fa-archive text-amber-600"></i>
                        </div>
                        <div class="text-left">
                            <span class="font-medium text-gray-800">Archived Table</span>
                            <p class="text-xs text-gray-500">View archived equipment</p>
                        </div>
                        <i class="fa-solid fa-check text-amber-600 ml-auto" 
                           x-show="activeTable === 'archived'"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>



                            <!-- Equipment Table (Only shows when activeTable === 'equipment') -->
<template x-if="activeTable === 'equipment'">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold mb-4">Available Equipment</h2>

        <!-- Search and Controls Row -->
        <div class="flex items-center justify-between gap-4 mb-4">
            <div class="flex items-center gap-4">
                <div class="relative flex items-center">
                    <input type="text" class="border shadow-lg p-1 rounded-full pl-8 border focus:border-dashColor outline-none"
                        id="searchEquipment" x-model="searchTerm" @input="applyFilters" placeholder="Search by name...">
                    <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-2 text-slate-400 text-sm"></i>
                </div>
                <div>
                    <label for="statusFilter">Status:</label>
                    <select id="statusFilter" x-model="statusFilter" @change="applyFilters()">
                        <option value="all">All</option>
                        <option value="available">Available</option>
                        <option value="borrowed">Borrowed</option>
                        <option value="damaged">Damaged</option>
                    </select>
                </div>
                <div>
    <label for="perPage">Show:</label>
    <select id="perPage" x-model="perPage" @change="applyFilters()">
        <option value="10">10</option>
        <option value="20">20</option>
        <option value="50">50</option>
    </select>
</div>
            </div>
            <div class="flex gap-3">
                <!-- Add Equipment Button -->
                <button @click="openAddModal()" 
                        class="flex gap-2 items-center justify-center py-2 bg-blue-600 hover:bg-blue-700 duration-500 text-white font-semibold text-sm px-4 shadow-lg rounded">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add Equipment</span>
                </button>
                
                <!-- Borrow Equipment Button -->
                <button @click="openBorrowModal()" 
                        class="flex gap-2 items-center justify-center py-2 bg-green-600 hover:bg-green-700 duration-500 text-white font-semibold text-sm px-4 shadow-lg rounded">
                    <i class="fa-solid fa-arrow-up-from-bracket"></i>
                    <span>Borrow Equipment</span>
                </button>
            </div>
        </div>

        <!-- Equipment Table -->
        <div class="rounded-md p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-tableShadow mt-5">
            <table class="w-full" id="equipmentTable">
                <thead class="text-black text-xs border-b border-gray-300">
                    <tr>
                        <th class="p-2">
                            <input type="checkbox" x-model="selectAll" @change="toggleAll">
                        </th>

                        <!-- Equipment Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group" @click="setSort('name')">
                            <div class="flex items-center justify-center">
                                <span>EQUIPMENT</span>
                                <i class="fa-solid ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down text-blue-600': sortBy === 'name' && sortAsc,
                                        'fa-arrow-up text-blue-600': sortBy === 'name' && !sortAsc,
                                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': sortBy !== 'name'
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Description Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group" @click="setSort('description')">
                            <div class="flex items-center justify-center">
                                <span>DESCRIPTION</span>
                                <i class="fa-solid ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down text-blue-600': sortBy === 'description' && sortAsc,
                                        'fa-arrow-up text-blue-600': sortBy === 'description' && !sortAsc,
                                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': sortBy !== 'description'
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Status Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group" @click="setSort('status')">
                            <div class="flex items-center justify-center">
                                <span>STATUS</span>
                                <i class="fa-solid ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down text-blue-600': sortBy === 'status' && sortAsc,
                                        'fa-arrow-up text-blue-600': sortBy === 'status' && !sortAsc,
                                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': sortBy !== 'status'
                                    }"></i>
                            </div>
                        </th>
                        
                        <th class="p-2">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="paginatedItems.length === 0">
                        <tr class="border-b border-gray-300 text-sm text-center">
                            <td colspan="6" class="p-2 text-gray-500">No equipment found</td>
                        </tr>
                    </template>

                    <template x-for="item in paginatedItems" :key="item.id">
                        <tr :class="item.status === 'borrowed' ? 'bg-gray-100' : ''" class="border-b border-gray-300 text-sm text-center relative">
                            <td class="p-2" :class="item.status === 'borrowed' ? 'text-gray-500' : ''">
                                <input type="checkbox" :value="item.id" @change="toggleSelection(item.id)" :checked="selectedItems.includes(item.id)">
                            </td>
                            <td class="p-2" :class="item.status === 'borrowed' ? 'text-gray-500' : ''" x-text="item.name"></td>
                            <td class="p-2 truncate" :class="item.status === 'borrowed' ? 'text-gray-500' : ''" x-text="item.description" :title="item.description"></td>
                            <td class="p-2" :class="item.status === 'borrowed' ? 'opacity-90' : ''">
                                <span :class="{
                                'bg-green-100 text-green-800': item.status === 'available',
                                'bg-yellow-100 text-yellow-800': item.status === 'borrowed',
                                'bg-red-100 text-red-800': item.status === 'damaged'
                            }" class="px-2 py-1 rounded-full text-xs font-semibold" x-text="item.status"></span>
                            </td>
                            <td class="p-2">
                                <div class="flex justify-center items-center gap-2 relative" x-data="{ showMenu: false }">

                                    <!-- Ellipsis dropdown for more options -->
                                    <div class="relative">
                                        <button @click="showMenu = !showMenu" class="text-gray-600 hover:text-black px-2">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>

                                        <!-- Dropdown menu -->
                                        <div x-show="showMenu" @click.away="showMenu = false"
                                            class="absolute right-0 mt-2 w-28 bg-white border border-gray-300 rounded shadow-md z-50">
                                            <button @click="openEditModal(item)"
                                                class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">
                                                <i class="fa-solid fa-edit mr-1"></i> Edit
                                            </button>
                                            <button @click="toggleDamaged(item)"
                                                class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">
                                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                                <span x-text="item.status === 'damaged' ? 'Mark as Available' : 'Mark as Damaged'"></span>
                                            </button>
                                            <button @click="archiveItem(item.id)"
                                                class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100 text-amber-600">
                                                <i class="fa-solid fa-box-archive mr-1"></i> Archive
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
                    <div x-show="selectedItems.length > 0" class="flex items-center gap-3">
                        <span x-text="selectedItems.length + ' record(s) selected'"></span>
                        <button class="bg-amber-600 hover:bg-amber-700 text-white px-2 py-1 rounded" @click="archiveSelectedItems()">
                            Archive Selected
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
</template>

                        <!-- Borrowed Table (Only shows when activeTable === 'borrowed') -->
<template x-if="activeTable === 'borrowed'">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold mb-4">Borrowed Equipment</h2>

        <div class="flex items-center gap-2 mb-4 flex-wrap">
            <!-- Search Bar -->
            <div class="relative flex items-center">
                <input type="text" class="border shadow-lg p-1 rounded-full pl-8 border focus:border-dashColor outline-none"
                    id="searchBorrowedEquipment" x-model="borrowedSearchTerm" @input="applyBorrowedFilters" placeholder="Search by equipment...">
                <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-2 text-slate-400 text-sm"></i>
            </div>

            <!-- Show Dropdown -->
            <label for="borrowedPerPage">Show:</label>
            <select id="borrowedPerPage" x-model="borrowedPerPage" @change="applyBorrowedFilters"
                class="border rounded px-2 py-1">
                <option value="10">10</option>
                <option value="20">20</option>
                <option value="50">50</option>
            </select>

            <!-- Start Date -->
            <label for="startDate" class="text-sm font-medium text-gray-700">Start Date:</label>
            <input type="date" id="startDate" x-model="borrowedStartDate" @change="applyBorrowedFilters"
                class="border rounded px-2 py-1">

            <!-- End Date -->
            <label for="endDate" class="text-sm font-medium text-gray-700">End Date:</label>
            <input type="date" id="endDate" x-model="borrowedEndDate" @change="applyBorrowedFilters"
                class="border rounded px-2 py-1">
        </div>

        <!-- Borrowed Equipment Table -->
        <div class="rounded-md p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-tableShadow mt-5">
            <table class="w-full" id="borrowedTable">
                <thead class="text-black text-xs border-b border-gray-300">
    <tr>
        <!-- Borrower Column with Sorting -->
        <th class="p-2 cursor-pointer relative group" @click="setBorrowedSort('borrower_name')">
            <div class="flex items-center justify-center">
                <span>BORROWER</span>
                <i class="fa-solid ml-1 transition-opacity"
                    :class="{
                        'fa-arrow-down text-blue-600': borrowedSortBy === 'borrower_name' && borrowedSortAsc,
                        'fa-arrow-up text-blue-600': borrowedSortBy === 'borrower_name' && !borrowedSortAsc,
                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': borrowedSortBy !== 'borrower_name'
                    }"></i>
            </div>
        </th>
        
        <!-- Equipment Column -->
        <th class="p-2">EQUIPMENT</th>
        
        <!-- Borrowed Time Column with Sorting -->
        <th class="p-2 cursor-pointer relative group" @click="setBorrowedSort('time_borrowed')">
            <div class="flex items-center justify-center">
                <span>BORROWED TIME</span>
                <i class="fa-solid ml-1 transition-opacity"
                    :class="{
                        'fa-arrow-down text-blue-600': borrowedSortBy === 'time_borrowed' && borrowedSortAsc,
                        'fa-arrow-up text-blue-600': borrowedSortBy === 'time_borrowed' && !borrowedSortAsc,
                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': borrowedSortBy !== 'time_borrowed'
                    }"></i>
            </div>
        </th>
        
        <!-- Received Time Column with Sorting (MOVED BEFORE RECEIVED BY) -->
        <th class="p-2 cursor-pointer relative group" @click="setBorrowedSort('time_returned')">
            <div class="flex items-center justify-center">
                <span>RECEIVED TIME</span>
                <i class="fa-solid ml-1 transition-opacity"
                    :class="{
                        'fa-arrow-down text-blue-600': borrowedSortBy === 'time_returned' && borrowedSortAsc,
                        'fa-arrow-up text-blue-600': borrowedSortBy === 'time_returned' && !borrowedSortAsc,
                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': borrowedSortBy !== 'time_returned'
                    }"></i>
            </div>
        </th>
        
        <!-- Received By Column with Sorting -->
        <th class="p-2 cursor-pointer relative group" @click="setBorrowedSort('received_by')">
            <div class="flex items-center justify-center">
                <span>RECEIVED BY</span>
                <i class="fa-solid ml-1 transition-opacity"
                    :class="{
                        'fa-arrow-down text-blue-600': borrowedSortBy === 'received_by' && borrowedSortAsc,
                        'fa-arrow-up text-blue-600': borrowedSortBy === 'received_by' && !borrowedSortAsc,
                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': borrowedSortBy !== 'received_by'
                    }"></i>
            </div>
        </th>
        
        <!-- Status Column with Sorting -->
        <th class="p-2 cursor-pointer relative group" @click="setBorrowedSort('fully_returned')">
            <div class="flex items-center justify-center">
                <span>STATUS</span>
                <i class="fa-solid ml-1 transition-opacity"
                    :class="{
                        'fa-arrow-down text-blue-600': borrowedSortBy === 'fully_returned' && borrowedSortAsc,
                        'fa-arrow-up text-blue-600': borrowedSortBy === 'fully_returned' && !borrowedSortAsc,
                        'fa-arrow-down text-gray-400 opacity-0 group-hover:opacity-100': borrowedSortBy !== 'fully_returned'
                    }"></i>
            </div>
        </th>
        
        <th class="p-2">ACTION</th>
    </tr>
</thead>
                <tbody>
    <template x-if="paginatedBorrowedItems.length === 0">
        <tr class="border-b border-gray-300 text-sm text-center">
            <td colspan="7" class="p-2 text-gray-500">No borrowed items found</td>
        </tr>
    </template>

    <template x-for="item in paginatedBorrowedItems" :key="item.borrow_transaction_id">
        <tr class="border-b border-gray-300 hover:bg-blue-50 transition-colors duration-200 cursor-pointer"
            :class="item.fully_returned ? 'bg-gray-100 opacity-90' : (item.partially_returned ? 'bg-yellow-50' : '')"
            @click="openViewModal(item)">
            <!-- Borrower -->
            <td class="p-2 text-center">
                <span x-text="item.borrower_name"></span>
            </td>

            <!-- Equipment List -->
            <td class="p-2">
                <div class="space-y-2">
                    <template x-for="(equipment, index) in item.equipment_names_array" :key="index">
                        <div class="text-center" :class="item.item_return_statuses_array[index] == 1 ? 'line-through text-gray-500' : ''">
                            <span x-text="equipment"></span>
                        </div>
                    </template>
                </div>
            </td>

            <!-- Borrowed Time -->
            <td class="p-2 text-center">
                <span x-text="formatDate(item.time_borrowed)"></span>
            </td>

            <!-- RECEIVED TIME (MOVED BEFORE RECEIVED BY) -->
            <td class="p-2">
                <div class="space-y-2">
                    <template x-for="(returnTime, index) in item.item_return_times_array" :key="index">
                        <div x-show="item.item_return_statuses_array[index] == 1" class="text-center">
                            <span class="text-green-600" x-text="returnTime ? formatDate(returnTime) : '--'"></span>
                            <span class="text-xs text-gray-500 block">
                                <span x-text="item.equipment_names_array[index]"></span>
                            </span>
                        </div>
                    </template>
                    
                    <!-- Show -- when no items are returned -->
                    <template x-if="!item.item_return_times_array || item.item_return_times_array.length === 0 || !item.item_return_times_array.some((time, idx) => item.item_return_statuses_array[idx] == 1)">
                        <div class="text-center">
                            <span class="text-gray-400">--</span>
                        </div>
                    </template>
                </div>
            </td>

            <!-- RECEIVED BY (MOVED AFTER RECEIVED TIME) -->
            <td class="p-2">
                <div class="space-y-2">
                    <template x-for="(receiver, index) in item.item_received_by_array" :key="index">
                        <div x-show="item.item_return_statuses_array[index] == 1" class="text-center">
                            <span x-text="receiver || '--'"></span>
                            <span class="text-xs text-gray-500 block" x-text="item.equipment_names_array[index]"></span>
                        </div>
                    </template>
                    
                    <!-- Show -- when no items are returned -->
                    <template x-if="!item.item_received_by_array || item.item_received_by_array.length === 0 || !item.item_received_by_array.some((receiver, idx) => item.item_return_statuses_array[idx] == 1)">
                        <div class="text-center">
                            <span class="text-gray-400">--</span>
                        </div>
                    </template>
                </div>
            </td>

            <!-- Status -->
            <td class="p-2 text-center">
                <span x-show="item.fully_returned" class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">Fully Returned</span>
                <span x-show="item.partially_returned" class="bg-amber-100 text-amber-800 px-2 py-1 rounded-full text-xs">Partially Returned</span>
                <span x-show="!item.fully_returned && !item.partially_returned" class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">Borrowed</span>
            </td>

            <!-- Action -->
            <td class="p-2 text-center">
                <!-- Return Button -->
                <button
                    x-show="!item.fully_returned"
                    @click.stop="openReturnModal(item)"
                    class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm">
                    Return Equipment
                </button>
                
                <!-- View Details Note -->
                <div class="text-xs text-gray-500 mt-1" x-show="!item.fully_returned">
                    Click row to view details
                </div>
            </td>
        </tr>
    </template>
</tbody>
            </table>

            <!-- Pagination -->
            <div class="flex justify-between items-center p-2 mt-4">
                <span class="text-sm text-gray-600"
                    x-text="'Showing ' + (paginatedBorrowedItems.length === 0 ? 0 : ((borrowedCurrentPage - 1) * borrowedPerPage + 1)) + 
                    ' to ' + (paginatedBorrowedItems.length === 0 ? 0 : Math.min(borrowedCurrentPage * borrowedPerPage, borrowedItems.length)) + 
                    ' of ' + borrowedItems.length + ' entries'">
                </span>

                <div class="flex items-center space-x-1 text-sm">
                    <button @click="changeBorrowedPage(borrowedCurrentPage - 1)"
                        :disabled="borrowedCurrentPage === 1"
                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                        &lt;
                    </button>

                    <template x-for="page in getBorrowedPaginationRange()" :key="page">
                        <button @click="changeBorrowedPage(page)"
                            class="px-3 py-1 rounded border transition"
                            :class="{'bg-ueRed text-white font-bold': borrowedCurrentPage === page, 'bg-white text-gray-700': borrowedCurrentPage !== page}"
                            x-text="page"></button>
                    </template>

                    <button @click="changeBorrowedPage(borrowedCurrentPage + 1)"
                        :disabled="borrowedCurrentPage === borrowedTotalPages"
                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                        &gt;
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

                        <!-- Archived Table (Only shows when activeTable === 'archived') -->
<template x-if="activeTable === 'archived'">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold">Archived Equipment</h2>
            <div class="flex items-center gap-4">
                <button @click="fetchArchivedEquipment()" 
                        class="flex items-center gap-2 text-sm text-gray-600 hover:text-blue-600 transition-colors duration-200 group">
                    <i class="fa-solid fa-rotate transition-transform duration-300 group-hover:rotate-180"></i>
                    <span>Refresh</span>
                </button>
            </div>
        </div>

        <!-- Search and Controls for Archived Equipment -->
        <div class="flex items-center justify-between gap-4 mb-4">
            <div class="flex items-center gap-4">
                <div class="relative flex items-center">
                    <input type="text" class="border shadow-lg p-1 rounded-full pl-8 border focus:border-dashColor outline-none"
                        id="searchArchivedEquipment" x-model="archivedSearchTerm" @input="applyArchivedFilters" placeholder="Search...">
                    <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-2 text-slate-400 text-sm"></i>
                </div>
                <div>
                    <label for="archivedStatusFilter">Status:</label>
                    <select id="archivedStatusFilter" x-model="archivedStatusFilter" @change="applyArchivedFilters()">
                        <option value="all">All</option>
                        <option value="available">Available</option>
                        <option value="borrowed">Borrowed</option>
                        <option value="damaged">Damaged</option>
                    </select>
                </div>
                <div>
                    <label for="archivedPerPage">Show:</label>
                    <select id="archivedPerPage" x-model="archivedPerPage" @change="applyArchivedFilters()">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
            <div class="text-amber-600 font-medium" x-text="'Total Archived: ' + archivedItems.length"></div>
        </div>

        <!-- Archived Equipment Table -->
        <div class="rounded-md p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-tableShadow mt-5">
            <table class="w-full" id="archivedEquipmentTable">
                <thead class="text-black text-xs border-b border-gray-300">
                    <tr>
                        <!-- Equipment Name Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group select-none text-center" 
                            @click="setArchivedSort('name')">
                            <div class="flex items-center justify-center">
                                <span>EQUIPMENT</span>
                                <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down': archivedSortBy !== 'name' || (archivedSortBy === 'name' && archivedSortAsc), 
                                        'fa-arrow-up': archivedSortBy === 'name' && !archivedSortAsc
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Description Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group select-none text-center" 
                            @click="setArchivedSort('description')">
                            <div class="flex items-center justify-center">
                                <span>DESCRIPTION</span>
                                <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down': archivedSortBy !== 'description' || (archivedSortBy === 'description' && archivedSortAsc), 
                                        'fa-arrow-up': archivedSortBy === 'description' && !archivedSortAsc
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Status Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group select-none text-center" 
                            @click="setArchivedSort('status')">
                            <div class="flex items-center justify-center">
                                <span>STATUS</span>
                                <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down': archivedSortBy !== 'status' || (archivedSortBy === 'status' && archivedSortAsc), 
                                        'fa-arrow-up': archivedSortBy === 'status' && !archivedSortAsc
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Archived Date Column with Sorting -->
                        <th class="p-2 cursor-pointer relative group select-none text-center" 
                            @click="setArchivedSort('archived_date')">
                            <div class="flex items-center justify-center">
                                <span>ARCHIVED DATE</span>
                                <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                                    :class="{
                                        'fa-arrow-down': archivedSortBy !== 'archived_date' || (archivedSortBy === 'archived_date' && archivedSortAsc), 
                                        'fa-arrow-up': archivedSortBy === 'archived_date' && !archivedSortAsc
                                    }"></i>
                            </div>
                        </th>
                        
                        <!-- Action Column (No Sorting) -->
                        <th class="p-2 select-none text-center">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="archivedPaginatedItems.length === 0">
                        <tr class="border-b border-gray-300 text-sm text-center">
                            <td colspan="5" class="p-2 text-gray-500">No archived equipment found</td>
                        </tr>
                    </template>

                    <template x-for="item in archivedPaginatedItems" :key="item.id">
                        <tr class="border-b border-gray-300 text-sm text-center bg-amber-50">
                            <td class="p-2 text-amber-800 font-medium" x-text="item.name"></td>
                            <td class="p-2 text-amber-700 truncate" x-text="item.description" :title="item.description"></td>
                            <td class="p-2">
                                <span :class="{
                                    'bg-green-100 text-green-800': item.status === 'available',
                                    'bg-yellow-100 text-yellow-800': item.status === 'borrowed',
                                    'bg-red-100 text-red-800': item.status === 'damaged'
                                }" class="px-2 py-1 rounded-full text-xs font-semibold" x-text="item.status"></span>
                            </td>
                            <td class="p-2 text-amber-600">
                                <span x-text="item.archived_date ? formatDate(item.archived_date) : '--'"></span>
                            </td>
                            <td class="p-2">
                                <button @click="unarchiveItem(item)"
                                        class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                    <i class="fa-solid fa-box-open mr-1"></i> Restore
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>

            <!-- Pagination for Archived Equipment -->
            <div class="flex justify-between items-center p-2 mt-4">
                <!-- Showing Items Text -->
                <span class="text-sm text-gray-600"
                    x-text="'Showing ' + (archivedPaginatedItems.length === 0 ? 0 : ((archivedCurrentPage - 1) * archivedPerPage + 1)) + 
                    ' to ' + (archivedPaginatedItems.length === 0 ? 0 : Math.min(archivedCurrentPage * archivedPerPage, archivedFilteredItems.length)) + 
                    ' of ' + archivedFilteredItems.length + ' entries'">
                </span>

                <div class="flex items-center space-x-1 text-sm">
                    <button @click="changeArchivedPage(archivedCurrentPage - 1)"
                        :disabled="archivedCurrentPage === 1"
                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                        &lt;
                    </button>

                    <template x-for="page in getArchivedPaginationRange()" :key="page">
                        <button @click="changeArchivedPage(page)"
                            class="px-3 py-1 rounded border transition"
                            :class="{'bg-amber-600 text-white font-bold': archivedCurrentPage === page, 'bg-white text-gray-700': archivedCurrentPage !== page}"
                            x-text="page"></button>
                    </template>

                    <button @click="changeArchivedPage(archivedCurrentPage + 1)"
                        :disabled="archivedCurrentPage === archivedTotalPages"
                        class="px-2 py-1 rounded border bg-gray-100 text-gray-500 disabled:opacity-50">
                        &gt;
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>


                        <!-- Return All Modal -->
                        <div x-cloak
                            x-show="showReturnAllModal"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
                            @click.away="showReturnAllModal = false"
                            @keydown.escape.window="showReturnAllModal = false">

                            <div x-show="showReturnAllModal"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 transform scale-95"
                                x-transition:enter-end="opacity-100 transform scale-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 transform scale-100"
                                x-transition:leave-end="opacity-0 transform scale-95"
                                class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 overflow-hidden transform-gpu backface-visibility-hidden perspective-1000"
                                @click.stop>

                                <div class="bg-blue-600 text-white px-6 py-4">
                                    <h3 class="text-lg font-semibold" x-text="returnModalData.unreturnedCount === 1 ? 'Return Equipment' : 'Return All Equipment'"></h3>
                                </div>

                                <div class="p-6">
                                    <p class="mb-2 text-sm text-gray-600">Transaction ID: <span class="font-medium" x-text="returnModalData.transactionId"></span></p>
                                    <p class="mb-2 text-sm text-gray-600">Borrower: <span class="font-medium" x-text="returnModalData.borrowerName"></span></p>
                                    
                                    <div class="mb-4">
                                        <!-- Show single equipment -->
                                        <template x-if="returnModalData.unreturnedCount === 1">
                                            <div>
                                                <p class="font-medium mb-1">Equipment to return:</p>
                                                <div class="p-3 bg-gray-50 rounded border">
                                                    <p class="text-gray-700" x-text="returnModalData.equipmentNames[0]"></p>
                                                </div>
                                            </div>
                                            
                                        </template>
                                        
                                        <!-- Show multiple equipment -->
                                        <template x-if="returnModalData.unreturnedCount > 1">
                                            <div>
                                                <p class="font-medium mb-1">You are returning all <span x-text="returnModalData.unreturnedCount"></span> equipment items:</p>
                                                <div class="p-3 bg-gray-50 rounded border max-h-40 overflow-y-auto">
                                                    <ul class="list-disc pl-5">
                                                        <template x-for="(equipment, index) in returnModalData.equipmentNames" :key="index">
                                                            <li x-text="equipment" class="text-gray-700"></li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Return All Modal - Updated Received By Section -->
<div class="mb-4">
    <label for="receivedByAll" class="block text-sm font-medium text-gray-700 mb-1">Received By:</label>
    <div class="relative">
        <!-- Input field for typing -->
        <input type="text" 
               id="receivedByAll" 
               x-model="receivedByAll"
               @input="filterTraineeNames(receivedByAll)"
               @focus="showTraineeDropdownAll = true"
               @blur="setTimeout(() => showTraineeDropdownAll = false, 200)"
               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500"
               placeholder="Type name or select from dropdown">
        
        <!-- Dropdown arrow -->
        <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
            <i class="fa-solid fa-chevron-down text-gray-400"></i>
        </div>
        
        <!-- Dropdown list -->
        <div x-show="showTraineeDropdownAll && filteredTraineeNamesAll.length > 0"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
            <template x-for="name in filteredTraineeNamesAll" :key="name">
                <div @click="receivedByAll = name; showTraineeDropdownAll = false"
                     class="px-3 py-2 hover:bg-blue-50 cursor-pointer border-b last:border-b-0">
                    <span x-text="name"></span>
                </div>
            </template>
        </div>
    </div>
</div>

                                    <div class="flex justify-end gap-3 mt-6">
                                        <button @click="showReturnAllModal = false"
                                            class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded">
                                            Cancel
                                        </button>
                                        <button @click="confirmReturnAll()"
                                            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded"
                                            x-text="returnModalData.unreturnedCount === 1 ? 'Return Equipment' : 'Return All Equipment'">
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <!-- Return Individual Modal -->
<div x-cloak
    x-show="showReturnIndividualModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
    @click.away="showReturnIndividualModal = false"
    @keydown.escape.window="showReturnIndividualModal = false">

    <div x-show="showReturnIndividualModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="bg-white rounded-lg shadow-xl max-w-lg w-full mx-4 overflow-hidden transform-gpu backface-visibility-hidden perspective-1000"
        @click.stop>

        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4">
            <h3 class="text-lg font-semibold">Return Individual Equipment</h3>
        </div>

        <div class="p-6">
            <p class="mb-2 text-sm text-gray-600">Transaction ID: <span class="font-medium" x-text="returnModalData.transactionId"></span></p>
            <p class="mb-4 text-sm text-gray-600">Borrower: <span class="font-medium" x-text="returnModalData.borrowerName"></span></p>

            <div class="mb-4">
    <label for="receivedByIndividual" class="block text-sm font-medium text-gray-700 mb-1">Received By:</label>
    <div class="relative">
        <!-- Input field for typing -->
        <input type="text" 
               id="receivedByIndividual" 
               x-model="receivedByIndividual"
               @input="filterTraineeNames(receivedByIndividual)"
               @focus="showTraineeDropdownIndividual = true"
               @blur="setTimeout(() => showTraineeDropdownIndividual = false, 200)"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
               placeholder="Type name or select from dropdown">
        
        <!-- Dropdown arrow -->
        <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
            <i class="fa-solid fa-chevron-down text-gray-400"></i>
        </div>
        
        <!-- Dropdown list -->
        <div x-show="showTraineeDropdownIndividual && filteredTraineeNamesIndividual.length > 0"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
            <template x-for="name in filteredTraineeNamesIndividual" :key="name">
                <div @click="receivedByIndividual = name; showTraineeDropdownIndividual = false"
                     class="px-3 py-2 hover:bg-blue-50 cursor-pointer border-b last:border-b-0">
                    <span x-text="name"></span>
                </div>
            </template>
        </div>
    </div>
</div>

            <h4 class="font-medium text-sm mb-2">Select items to return:</h4>
            <p class="text-sm text-gray-600 mb-2">Click on items to select which equipment you want to return:</p>
            <div class="max-h-60 overflow-y-auto border rounded-lg">
                <template x-if="selectedItem">
                    <template x-for="(equipment, index) in selectedItem.equipment_names_array" :key="index">
                        <div 
                            @click="() => {
                                if (selectedItem.item_return_statuses_array[index] == 0) {
                                    toggleReturnItem(selectedItem.borrowed_item_ids_array[index]);
                                }
                            }"
                            :class="[
                                'flex items-center justify-between border-b last:border-b-0 p-3 transition-all duration-100 ease-in-out',
                                selectedItem.item_return_statuses_array[index] == 1 ? 'bg-gray-100/50' : 'hover:bg-blue-50/70 cursor-pointer active:scale-[0.995]',
                                selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index]) ? 'bg-gradient-to-r from-blue-50 to-blue-100 border-l-4 border-blue-500 shadow-sm' : ''
                            ]"
                            :style="selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index]) ? 'transform-origin: left center;' : ''">
                            <div class="flex items-center">
                                <!-- Animated checkmark indicator -->
                                <div class="mr-3 w-5 h-5 flex items-center justify-center transition-all duration-500">
                                    <div class="relative">
                                        <!-- Background circle for animation -->
                                        <div x-show="selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index])" 
                                            class="absolute inset-0 bg-blue-500 rounded-full animate-ping opacity-50"></div>
                                        
                                        <!-- Check icon -->
                                        <i 
                                            x-show="selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index])" 
                                            class="fa-solid fa-check text-white relative z-10 text-xs bg-blue-500 rounded-full w-4 h-4 flex items-center justify-center transition-all duration-300 transform scale-100"
                                            :class="selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index]) ? 'scale-100' : 'scale-0'">
                                        </i>
                                        
                                        <!-- Already returned check -->
                                        <i 
                                            x-show="selectedItem.item_return_statuses_array[index] == 1" 
                                            class="fa-solid fa-check-circle text-green-500 text-base transition-all duration-300"
                                            :class="selectedItem.item_return_statuses_array[index] == 1 ? 'scale-100' : 'scale-0'">
                                        </i>
                                    </div>
                                </div>
                                <div :class="[
                                    'transition-all duration-300',
                                    selectedItem.item_return_statuses_array[index] == 1 ? 'line-through text-gray-500' : '',
                                    selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index]) ? 'font-medium text-blue-700' : 'text-gray-700'
                                ]">
                                    <span x-text="equipment"></span>
                                    <template x-if="selectedItem.item_return_statuses_array[index] == 1">
                                        <span class="ml-2 text-xs text-green-600 transition-all duration-300">(Already returned)</span>
                                    </template>
                                </div>
                            </div>
                            
                            <!-- Selection indicator dot -->
                            <div x-show="selectedReturnItems.includes(selectedItem.borrowed_item_ids_array[index])" 
                                class="w-2 h-2 bg-blue-500 rounded-full animate-pulse ml-2"></div>
                        </div>
                    </template>
                </template>
            </div>


            <div class="flex justify-end gap-3 mt-6">
                <button @click="showReturnIndividualModal = false"
                    class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg transition-all duration-200 hover:scale-105 active:scale-95 font-medium">
                    Cancel
                </button>
                <button @click="confirmReturnIndividual()"
                    :disabled="selectedReturnItems.length === 0 || !receivedByIndividual"
                    class="px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg transition-all duration-200 hover:scale-105 active:scale-95 font-medium shadow-sm hover:shadow disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                    :class="selectedReturnItems.length > 0 ? 'shadow-blue-200' : ''">
                    Return Selected Items (<span x-text="selectedReturnItems.length"></span>)
                </button>
            </div>
        </div>
    </div>
</div>

                        <!-- Alert Box -->
                        <div x-cloak
                            x-show="alertMessage"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50 pointer-events-none"
                            @click.away="alertMessage = ''"
                            @keydown.escape.window="alertMessage = ''">

                            <div x-show="alertMessage"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 transform scale-95"
                                x-transition:enter-end="opacity-100 transform scale-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 transform scale-100"
                                x-transition:leave-end="opacity-0 transform scale-95"
                                class="flex flex-col items-center gap-3 p-10 w-96 h-56 rounded-xl shadow-lg bg-white transform-gpu backface-visibility-hidden perspective-1000 pointer-events-auto"
                                :class="alertType === 'success' ? 'text-green-600' : 'text-red-600'"
                                @click.stop>

                                <template x-if="alertType === 'success'">
                                    <div class="flex flex-col items-center gap-2 ">
                                        <i class="fa-regular fa-circle-check text-6xl animate-bounce"></i>
                                        <span class="font-bold text-4xl">Success</span>
                                    </div>
                                </template>

                                <span class="text-lg font-semibold" x-text="alertMessage"></span>
                            </div>
                        </div>

                        <!-- Add Equipment Modal -->
                        <div x-cloak
                            x-show="showAddModal"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50"
                            @click.self="showAddModal = false"
                            @keydown.escape.window="showAddModal = false">

                            <div x-show="showAddModal"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 transform scale-95"
                                x-transition:enter-end="opacity-100 transform scale-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 transform scale-100"
                                x-transition:leave-end="opacity-0 transform scale-95"
                                class="bg-white rounded-lg p-6 w-full max-w-lg max-h-[80vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
                                @click.stop>
                                <h2 class="text-xl font-bold mb-4">Add New Equipment</h2>

                                <form @submit.prevent="addEquipment()">
                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="add-equipment-name">
                                            Equipment Name
                                        </label>
                                        <input type="text" id="add-equipment-name" x-model="currentItem.name"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300" required>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="add-equipment-description">
                                            Description
                                        </label>
                                        <div class="relative">
                                            <input type="text" id="add-equipment-description" x-model="currentItem.description"
                                                class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300"
                                                placeholder="Type or select a description">
                                            <div class="absolute top-full left-0 w-full bg-white border rounded-lg shadow-md max-h-40 overflow-y-auto z-10"
                                                x-show="equipmentDescriptions.length > 0 && currentItem.description !== ''">
                                                <template x-for="description in equipmentDescriptions" :key="description">
                                                    <div @click="currentItem.description = description; equipmentDescriptions = []"
                                                        class="px-3 py-2 cursor-pointer hover:bg-gray-100">
                                                        <span x-text="description"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="add-equipment-status">
                                            Status
                                        </label>
                                        <select id="add-equipment-status" x-model="currentItem.status"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300">
                                            <option value="available">Available</option>
                                            <option value="borrowed">Borrowed</option>
                                            <option value="damaged">Damaged</option>
                                        </select>
                                    </div>

                                    <div class="flex justify-end gap-3 mt-6">
                                        <button type="button" @click="showAddModal = false"
                                            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-gray-800">
                                            Cancel
                                        </button>
                                        <button type="submit"
                                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg text-white">
                                            Add Equipment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Edit Equipment Modal -->
                        <div x-cloak
                            x-show="showEditModal"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50"
                            @click.self="showEditModal = false"
                            @keydown.escape.window="showEditModal = false">

                            <div x-show="showEditModal"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 transform scale-95"
                                x-transition:enter-end="opacity-100 transform scale-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 transform scale-100"
                                x-transition:leave-end="opacity-0 transform scale-95"
                                class="bg-white rounded-lg p-6 w-full max-w-lg max-h-[80vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
                                @click.stop>
                                <h2 class="text-xl font-bold mb-4">Edit Equipment</h2>

                                <form @submit.prevent="updateEquipment()">
                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-equipment-name">
                                            Equipment Name
                                        </label>
                                        <input type="text" id="edit-equipment-name" x-model="currentItem.name"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300" required>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-equipment-description">
                                            Description
                                        </label>
                                        <textarea id="edit-equipment-description" x-model="currentItem.description"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300" rows="3"></textarea>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-equipment-status">
                                            Status
                                        </label>
                                        <select id="edit-equipment-status" x-model="currentItem.status"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300">
                                            <option value="available">Available</option>
                                            <option value="borrowed">Borrowed</option>
                                            <option value="damaged">Damaged</option>
                                        </select>
                                    </div>

                                    <div class="flex justify-end gap-3 mt-6">
                                        <button type="button" @click="showEditModal = false"
                                            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-gray-800">
                                            Cancel
                                        </button>
                                        <button type="submit"
                                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg text-white">
                                            Update Equipment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Borrow Equipment Modal -->
                        <div x-cloak
                            x-show="showBorrowModal"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50"
                            @click.self="showBorrowModal = false"
                            @keydown.escape.window="showBorrowModal = false">

                            <div x-show="showBorrowModal"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 transform scale-95"
                                x-transition:enter-end="opacity-100 transform scale-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 transform scale-100"
                                x-transition:leave-end="opacity-0 transform scale-95"
                                class="bg-white rounded-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 transform-gpu backface-visibility-hidden perspective-1000"
                                @click.stop>
                                <h2 class="text-xl font-bold mb-4">Borrow Equipment</h2>

                                <form @submit.prevent="borrowEquipment()">
                                    <div class="mb-4">
                                        <label for="equipmentSearch" class="block text-gray-700 text-sm font-bold mb-2">
                                            Select Equipment (Multiple)
                                        </label>

                                        <!-- Search input -->
                                        <div class="relative mb-2">
                                            <label for="equipmentSearch" class="sr-only">Search equipment</label>
                                            <input
                                                type="text"
                                                id="equipmentSearch"
                                                placeholder="Search equipment..."
                                                x-model="equipmentSearch"
                                                @input="filterEquipment()"
                                                class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300">
                                        </div>

                                        <!-- Selected equipment badges -->
                                        <div class="flex flex-wrap gap-2 mb-2" x-show="selectedEquipment.length > 0">
                                            <template x-for="(item, index) in selectedEquipment" :key="index">
                                                <div class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-sm flex items-center">
                                                    <span x-text="item.name"></span>
                                                    <button type="button" @click="removeSelectedEquipment(item)" class="ml-1 text-blue-600 hover:text-blue-800">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>

                                        

                                        <!-- Equipment dropdown -->
                                        <div class="border rounded-lg max-h-36 overflow-y-auto" x-show="showEquipmentDropdown">

                                            <template x-for="item in filteredEquipment" :key="item.id">
                                                <div
                                                    @click="addSelectedEquipment(item)"
                                                    class="px-3 py-2 hover:bg-gray-100 cursor-pointer flex items-center"
                                                    :class="{'bg-gray-50': isEquipmentSelected(item)}">
                                                    <span class="flex-grow" x-text="item.name"></span>
                                                    <span x-show="isEquipmentSelected(item)" class="text-green-600">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </span>
                                                </div>
                                            </template>
                                            <div x-show="filteredEquipment.length === 0" class="px-3 py-2 text-gray-500">
                                                No equipment found
                                            </div>
                                        </div>

                                        <div class="text-sm text-gray-600 mt-1" x-show="selectedEquipment.length > 0">
                                            <span x-text="selectedEquipment.length"></span> item(s) selected
                                        </div>
                                        <div class="text-sm text-red-600 mt-1" x-show="equipmentError">
                                            Please select at least one equipment item
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="borrower-name">
                                            Borrower Name
                                        </label>
                                        <div class="relative">
                                            <input 
                                                type="text" 
                                                id="borrower-name" 
                                                x-model="borrowForm.borrower_name"
                                                @input="filterBorrowers()"
                                                @focus="showBorrowerDropdown = true"
                                                class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300" 
                                                required>
                                            
                                            <!-- Borrower dropdown -->
                                            <div 
                                                x-show="showBorrowerDropdown && filteredBorrowers.length > 0"
                                                @click.away="showBorrowerDropdown = false"
                                                class="absolute top-full left-0 w-full bg-white border border-gray-300 rounded-lg shadow-lg z-50 max-h-60 overflow-y-auto">
                                                <template x-for="borrower in filteredBorrowers" :key="borrower">
                                                    <div 
                                                        @click="borrowForm.borrower_name = borrower; showBorrowerDropdown = false"
                                                        class="px-3 py-2 hover:bg-blue-50 cursor-pointer border-b last:border-b-0">
                                                        <span x-text="borrower"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="block text-gray-700 text-sm font-bold mb-2" for="return-date">
                                            Expected Return Date
                                        </label>
                                        <input type="date" id="return-date" x-model="borrowForm.return_date"
                                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring focus:border-blue-300" required>
                                    </div>

                                    <div class="flex justify-end gap-3 mt-6">
                                        <button type="button" @click="showBorrowModal = false"
                                            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-gray-800">
                                            Cancel
                                        </button>
                                        <button type="submit"
                                            class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-white">
                                            Borrow Equipment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- View Equipment Details Modal -->
        <div x-cloak
            x-show="showViewModal"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
            @click.away="showViewModal = false"
            @keydown.escape.window="showViewModal = false">

            <div x-show="showViewModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 transform scale-95"
                x-transition:enter-end="opacity-100 transform scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 transform scale-100"
                x-transition:leave-end="opacity-0 transform scale-95"
                class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 overflow-hidden max-h-[90vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
                @click.stop>
        <!-- Modal Header -->
        <div class="bg-blue-600 text-white px-6 py-4 flex justify-between items-center">
            <h3 class="text-lg font-semibold">Borrowed Equipment Details</h3>
            <button @click="showViewModal = false" class="text-white hover:text-gray-200">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>

        <!-- Modal Content -->
        <div class="p-6" x-data="{ activeTab: 'equipment' }">
            <!-- Transaction Summary -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="font-semibold text-gray-700 mb-2">Transaction Information</h4>
                    <div class="space-y-2">
                        <p class="text-sm"><span class="font-medium">Transaction ID:</span> 
                            <span class="ml-2" x-text="viewModalData?.transactionId"></span></p>
                        <p class="text-sm"><span class="font-medium">Borrower:</span> 
                            <span class="ml-2" x-text="viewModalData?.borrowerName"></span></p>
                        <p class="text-sm"><span class="font-medium">Status:</span> 
                            <span class="ml-2 px-2 py-1 rounded-full text-xs font-semibold"
                                :class="{
                                    'bg-green-100 text-green-800': viewModalData?.status === 'Fully Returned',
                                    'bg-amber-100 text-amber-800': viewModalData?.status === 'Partially Returned',
                                    'bg-blue-100 text-blue-800': viewModalData?.status === 'Borrowed'
                                }"
                                x-text="viewModalData?.status"></span></p>
                    </div>
                </div>
                
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="font-semibold text-gray-700 mb-2">Timeline</h4>
                    <div class="space-y-2">
                        <p class="text-sm"><span class="font-medium">Borrowed Time:</span> 
                            <span class="ml-2" x-text="viewModalData?.timeBorrowed"></span></p>
                        <p class="text-sm"><span class="font-medium">Returned Time:</span> 
                            <span class="ml-2" x-text="viewModalData?.timeReturned"></span></p>
                        <p class="text-sm"><span class="font-medium">Items:</span> 
                            <span class="ml-2" x-text="viewModalData?.totalItems"></span> total, 
                            <span class="ml-1" x-text="viewModalData?.unreturnedCount"></span> unreturned</p>
                    </div>
                </div>
            </div>

            <!-- Equipment List -->
            <div class="mb-6">
                <h4 class="font-semibold text-gray-700 mb-3">Equipment List</h4>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse border border-gray-300">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="border border-gray-300 px-4 py-2 text-left">Equipment</th>
                                <th class="border border-gray-300 px-4 py-2 text-left">Status</th>
                                <th class="border border-gray-300 px-4 py-2 text-left">Return Time</th>
                                <th class="border border-gray-300 px-4 py-2 text-left">Received By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(equipment, index) in viewModalData?.equipmentList" :key="index">
                                <tr :class="index % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
                                    <td class="border border-gray-300 px-4 py-2" x-text="equipment.name"></td>
                                    <td class="border border-gray-300 px-4 py-2">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold"
                                            :class="{
                                                'bg-green-100 text-green-800': equipment.status === 'Returned',
                                                'bg-blue-100 text-blue-800': equipment.status === 'Borrowed'
                                            }"
                                            x-text="equipment.status"></span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-2" x-text="equipment.returnTime || '--'"></td>
                                    <td class="border border-gray-300 px-4 py-2" x-text="equipment.receivedBy"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Summary -->
            <div class="bg-blue-50 p-4 rounded-lg">
                <h4 class="font-semibold text-blue-700 mb-2">Summary</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="text-center">
                        <p class="text-2xl font-bold text-blue-600" x-text="viewModalData?.totalItems"></p>
                        <p class="text-gray-600">Total Items</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-green-600" 
                            x-text="(viewModalData?.totalItems || 0) - (viewModalData?.unreturnedCount || 0)"></p>
                        <p class="text-gray-600">Returned Items</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-amber-600" x-text="viewModalData?.unreturnedCount"></p>
                        <p class="text-gray-600">Unreturned Items</p>
                    </div>
                </div>
            </div>

            <!-- Close Button -->
            <div class="flex justify-end mt-6">
                <button @click="showViewModal = false"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<div x-cloak
    x-show="showDamageModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
    @click.away="showDamageModal = false"
    @keydown.escape.window="showDamageModal = false">

    <div x-show="showDamageModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 overflow-hidden transform-gpu backface-visibility-hidden perspective-1000"
        @click.stop>


        <div class="p-6">
            <div class="flex items-center justify-center mb-4">
                <div class="rounded-full p-3"
                    :class="damageModalData?.newStatus === 'damaged' ? 'bg-red-100' : 'bg-green-100'">
                    <i class="fa-solid text-xl"
                        :class="damageModalData?.newStatus === 'damaged' ? 'fa-triangle-exclamation text-red-600' : 'fa-check-circle text-green-600'"></i>
                </div>
            </div>
            
            <h3 class="text-lg font-semibold text-center mb-2">
                <span x-text="damageModalData?.newStatus === 'damaged' ? 'Mark as Damaged' : 'Mark as Available'"></span>
            </h3>
            
            <p class="text-gray-600 text-center mb-4">
                Are you sure you want to mark 
                <span class="font-semibold" x-text="damageModalData?.name"></span> as 
                <span class="font-semibold" 
                    :class="damageModalData?.newStatus === 'damaged' ? 'text-red-600' : 'text-green-600'"
                    x-text="damageModalData?.newStatus"></span>?
            </p>
            
            <div class="flex justify-center gap-3 mt-6">
                <button @click="showDamageModal = false"
                    class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg transition duration-200">
                    Cancel
                </button>
                <button @click="confirmToggleDamaged()"
                    class="px-4 py-2 text-white rounded-lg transition duration-200"
                    :class="damageModalData?.newStatus === 'damaged' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<div x-cloak
    x-show="damageAlertMessage"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50 pointer-events-none"
    @click.away="damageAlertMessage = ''"
    @keydown.escape.window="damageAlertMessage = ''">

    <div x-show="damageAlertMessage"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="flex flex-col items-center gap-3 p-6 w-80 rounded-xl shadow-lg pointer-events-auto transform-gpu backface-visibility-hidden perspective-1000"
        :class="damageAlertType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'"
        @click.stop>

        
        <template x-if="damageAlertType === 'success'">
            <div class="flex flex-col items-center gap-2">
                <i class="fa-regular fa-circle-check text-5xl animate-pulse"></i>
                <span class="font-bold text-xl">Success</span>
            </div>
        </template>
        
        <template x-if="damageAlertType === 'error'">
            <div class="flex flex-col items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-5xl animate-pulse"></i>
                <span class="font-bold text-xl">Error</span>
            </div>
        </template>
        
        <span class="text-center font-medium" x-text="damageAlertMessage"></span>
        
        <button @click="damageAlertMessage = ''"
            class="mt-2 px-4 py-1 rounded transition"
            :class="damageAlertType === 'success' ? 'bg-green-600 hover:bg-green-700 text-white' : 'bg-red-600 hover:bg-red-700 text-white'">
            OK
        </button>
    </div>
</div>

<!-- Restore Equipment Modal -->
<div x-cloak
    x-show="showRestoreModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50 pointer-events-none"
    @click.away="showRestoreModal = false"
    @keydown.escape.window="showRestoreModal = false">

    <div x-show="showRestoreModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="flex flex-col items-center gap-4 p-8 w-96 rounded-xl shadow-lg pointer-events-auto transform-gpu backface-visibility-hidden perspective-1000"
        :class="restoreModalData.success ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'"
        @click.stop>

        <!-- Icon -->
        <div class="rounded-full p-4"
            :class="restoreModalData.success ? 'bg-green-100' : 'bg-red-100'">
            <i class="fa-solid text-3xl"
                :class="restoreModalData.success ? 'fa-circle-check text-green-600' : 'fa-circle-exclamation text-red-600'"></i>
        </div>
        
        <!-- Title -->
        <h3 class="text-xl font-bold"
            :class="restoreModalData.success ? 'text-green-800' : 'text-red-800'">
            <span x-text="restoreModalData.success ? 'Success!' : 'Error!'"></span>
        </h3>
        
        <!-- Item Name -->
        <div class="text-center" x-show="restoreModalData.itemName">
            <p class="text-sm text-gray-600">Equipment:</p>
            <p class="font-semibold" x-text="restoreModalData.itemName"></p>
        </div>
        
        <!-- Message -->
        <p class="text-center font-medium"
            :class="restoreModalData.success ? 'text-green-700' : 'text-red-700'"
            x-text="restoreModalData.message"></p>
        
        <!-- Close Button -->
        <button @click="showRestoreModal = false"
            class="mt-4 px-6 py-2 rounded-lg transition font-medium"
            :class="restoreModalData.success ? 'bg-green-600 hover:bg-green-700 text-white' : 'bg-red-600 hover:bg-red-700 text-white'">
            OK
        </button>
    </div>
</div>
<div x-cloak
    x-show="showAvailableModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
    @click.away="showAvailableModal = false"
    @keydown.escape.window="showAvailableModal = false">

    <div x-show="showAvailableModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[80vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
        @click.stop>
        
        <!-- Modal Header -->
        <div class="bg-green-600 text-white px-6 py-4 flex justify-between items-center sticky top-0 z-10">
            <div>
                <h3 class="text-lg font-semibold">Available Equipment</h3>
                <p class="text-sm text-green-100 mt-1">
                    <span x-text="availableEquipment.length"></span> equipment items available for borrowing
                </p>
            </div>
            <button @click="showAvailableModal = false" class="text-white hover:text-gray-200">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>

        <!-- Modal Content -->
        <div class="p-6">
            <!-- Equipment Table -->
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Equipment</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <template x-if="availableEquipment.length === 0">
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                    No available equipment found
                                </td>
                            </tr>
                        </template>
                        <template x-for="item in availableEquipment" :key="item.id">
                            <tr class="hover:bg-green-50 transition-colors duration-150">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-gray-900" x-text="item.name"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-600" x-text="item.description || 'No description'"></div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fa-solid fa-check-circle mr-1"></i>
                                        Available
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Summary -->
            <div class="mt-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fa-solid fa-info-circle text-green-600 mr-3"></i>
                    <div>
                        <p class="text-sm font-medium text-green-800">
                            Equipment marked as "Available" can be borrowed for use. 
                            Click "Borrow Equipment" button to start a borrowing transaction.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Close Button -->
            <div class="flex justify-end mt-6">
                <button @click="showAvailableModal = false"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Borrowed Equipment Modal -->
<div x-cloak
    x-show="showBorrowedModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
    @click.away="showBorrowedModal = false"
    @keydown.escape.window="showBorrowedModal = false">

    <div x-show="showBorrowedModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[80vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
        @click.stop>
        
        <!-- Modal Header -->
        <div class="bg-blue-600 text-white px-6 py-4 flex justify-between items-center sticky top-0 z-10">
            <div>
                <h3 class="text-lg font-semibold">Borrowed Equipment</h3>
                <p class="text-sm text-blue-100 mt-1">
                    <span x-text="borrowedEquipment.length"></span> equipment items currently borrowed
                </p>
            </div>
            <button @click="showBorrowedModal = false" class="text-white hover:text-gray-200">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>

        <!-- Modal Content -->
        <div class="p-6">
            <!-- Equipment Table -->
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Equipment</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <template x-if="borrowedEquipment.length === 0">
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                    No borrowed equipment found
                                </td>
                            </tr>
                        </template>
                        <template x-for="item in borrowedEquipment" :key="item.id">
                            <tr class="hover:bg-blue-50 transition-colors duration-150">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-gray-900" x-text="item.name"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-600" x-text="item.description || 'No description'"></div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fa-solid fa-hand-holding mr-1"></i>
                                        Borrowed
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Summary -->
            <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fa-solid fa-info-circle text-blue-600 mr-3"></i>
                    <div>
                        <p class="text-sm font-medium text-blue-800">
                            Equipment marked as "Borrowed" is currently in use. 
                            You can view detailed borrowing information in the "Borrowed Table".
                        </p>
                    </div>
                </div>
            </div>

            <!-- View Borrowed Table Button -->
            <div class="flex justify-between items-center mt-6">
                <button @click="showBorrowedModal = false; activeTable = 'borrowed'"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center">
                    <i class="fa-solid fa-table mr-2"></i>
                    View Borrowed Table
                </button>
                <button @click="showBorrowedModal = false"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Damaged Equipment Modal -->
<div x-cloak
    x-show="showDamagedModal"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center z-50"
    @click.away="showDamagedModal = false"
    @keydown.escape.window="showDamagedModal = false">

    <div x-show="showDamagedModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[80vh] overflow-y-auto transform-gpu backface-visibility-hidden perspective-1000"
        @click.stop>
        
        <!-- Modal Header -->
        <div class="bg-red-600 text-white px-6 py-4 flex justify-between items-center sticky top-0 z-10">
            <div>
                <h3 class="text-lg font-semibold">Damaged Equipment</h3>
                <p class="text-sm text-red-100 mt-1">
                    <span x-text="damagedEquipment.length"></span> equipment items currently marked as damaged
                </p>
            </div>
            <button @click="showDamagedModal = false" class="text-white hover:text-gray-200">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>

        <!-- Modal Content -->
        <div class="p-6">
            <!-- Equipment Table -->
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Equipment</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <template x-if="damagedEquipment.length === 0">
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    No damaged equipment found
                                </td>
                            </tr>
                        </template>
                        <template x-for="item in damagedEquipment" :key="item.id">
                            <tr class="hover:bg-red-50 transition-colors duration-150">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-gray-900" x-text="item.name"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-600" x-text="item.description || 'No description'"></div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                        Damaged
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <button @click="toggleDamaged(item)"
                                        class="text-green-600 hover:text-green-800 font-medium text-sm flex items-center">
                                        <i class="fa-solid fa-check-circle mr-1"></i>
                                        Mark as Available
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Summary -->
            <div class="mt-6 bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fa-solid fa-info-circle text-red-600 mr-3"></i>
                    <div>
                        <p class="text-sm font-medium text-red-800">
                            Damaged equipment cannot be borrowed until repaired. 
                            Click "Mark as Available" on an item once it has been repaired and is ready for use.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Close Button -->
            <div class="flex justify-end mt-6">
                <button @click="showDamagedModal = false"
                    class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
    </div>

    
</body>

</html>