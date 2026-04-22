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
    <title>Student</title>
    
    <!-- Cropper.js CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    
    <!-- Animate.css for additional animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <?php include "styles/styles.php" ?>
</head>

<body x-data="{
        modalAdd: false,
        modalEdit: false,
        traineeList: [],
        lastUpdate: null,
        paginatedList: [],
        filteredList: [], // Initialize filteredList
        perPage: 5,
        currentPage: 1,
        totalPages: 1,
        searchTerm: '',  // No storage, resets on page refresh/change
        trainee_id: '',
        time_in: '07:30',
        time_out: '17:00',
        lunch_start: '12:00',
        lunch_end: '13:00',
        allow_overtime: false,
        student_number: '',
        lastname: '',
        firstname: '',
        profile:'',
        batch:'',
        set_hours:'',
        profile_pic:'',
        showAdvancedFilter: false,
        searchField: 'all',
        isEditingExistingImage: false,
        originalProfilePic: '',
        searchType: 'contains',
        showColumnFilter: false,
        columnFilters: [
            { key: 'profile', label: 'Profile', visible: true },
            { key: 'trainee_id', label: 'Trainee ID', visible: true },
            { key: 'student_number', label: 'Student No.', visible: true },
            { key: 'lastname', label: 'Last Name', visible: true },
            { key: 'firstname', label: 'First Name', visible: true },
            { key: 'status', label: 'Status', visible: true },
            { key: 'hours', label: 'Hours', visible: true },
            { key: 'batch', label: 'Batch', visible: true },
            { key: 'created_at', label: 'Date Created', visible: true },
            { key: 'actions', label: 'Actions', visible: true }
        ],
        
        // Cropping properties
        selectedImage: null,
        cropper: null,
        croppedImageUrl: '',
        croppedImageData: '',
        
        // Edit modal cropping properties
        selectedImageEdit: null,
        cropperEdit: null,
        croppedImageUrlEdit: '',
        croppedImageDataEdit: '',
        
        // Error messages
        lastnameErrMsg:[],
        firstnameErrMsg:[],
        ojtErrMsg:[],
        studentErrMsg : [],
        batchErrMsg: [], // Added missing variable
        errMsg: '',
        hasError: false,
        alertMessage: '',
        alertType: '',
        selectedTrainees: [], // Initialize selectedStudents
        selectAll: false,
        sortBy: '',
        sortAsc: true,
        statusFilter: 'all',

        updateStatus(trainee_id, status) {
            fetch('databases/update-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    trainee_id: trainee_id,
                    status: status 
                }),
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    this.showAlert('Status updated successfully.', 'success');
                    this.getTrainee(); // Refresh the list
                } else {
                    this.showAlert(data.message || 'Failed to update status.', 'error');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                this.showAlert('An error occurred.', 'error');
            });
        },

        editExistingImage() {
            if (!this.profile_pic) return;
            
            this.isEditingExistingImage = true;
            this.selectedImageEdit = this.profile_pic;
            this.originalProfilePic = this.profile_pic;
            
            this.$nextTick(() => {
                const image = document.getElementById('imageToCropEdit');
                if (image) {
                    // Destroy previous cropper instance if exists
                    if (this.cropperEdit) {
                        this.cropperEdit.destroy();
                    }
                    
                    image.src = this.selectedImageEdit;
                    this.cropperEdit = new Cropper(image, {
                        aspectRatio: 1, // Square aspect ratio
                        viewMode: 1,
                        autoCropArea: 0.8,
                        responsive: true,
                        restore: false,
                        guides: true,
                        center: true,
                        highlight: false,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                    });
                }
            });
        },

        calculateTotalHours() {
            if (!this.time_in || !this.time_out) return '0 hours';
            
            const start = this.timeToMinutes(this.time_in);
            const end = this.timeToMinutes(this.time_out);
            
            if (end <= start) return 'Invalid schedule';
            
            let totalMinutes = end - start;
            
            // Subtract lunch break if defined
            if (this.lunch_start && this.lunch_end) {
                const lunchStart = this.timeToMinutes(this.lunch_start);
                const lunchEnd = this.timeToMinutes(this.lunch_end);
                
                if (lunchEnd > lunchStart) {
                    totalMinutes -= (lunchEnd - lunchStart);
                }
            } else {
                // Default 1 hour lunch
                totalMinutes -= 60;
            }
            
            const hours = Math.floor(totalMinutes / 60);
            const minutes = totalMinutes % 60;
            
            return `${hours} hour${hours !== 1 ? 's' : ''}${minutes > 0 ? ` ${minutes} minute${minutes !== 1 ? 's' : ''}` : ''}`;
        },

        timeToMinutes(timeStr) {
            if (!timeStr) return 0;
            const [hours, minutes] = timeStr.split(':').map(Number);
            return hours * 60 + minutes;
        },
        
        formatTimeRange(start, end) {
            const formatTime = (time) => {
                const [hours, minutes] = time.split(':');
                const hour = parseInt(hours);
                const ampm = hour >= 12 ? 'PM' : 'AM';
                const displayHour = hour % 12 || 12;
                return `${displayHour}:${minutes} ${ampm}`;
            };
            
            return `${formatTime(start)} - ${formatTime(end)}`;
        },

        removeExistingImage() {
            if (confirm('Are you sure you want to remove the profile picture?')) {
                this.profile_pic = 'images/default-profile.jpg';
                this.croppedImageDataEdit = '';
                this.croppedImageUrlEdit = '';
                this.selectedImageEdit = null;
                this.isEditingExistingImage = false;
                
                // Clear the file input if it has a file
                const fileInput = document.getElementById('profileInputEdit');
                if (fileInput) fileInput.value = '';
                
                // Clear the cropped image input
                const croppedInput = document.getElementById('croppedImageInputEdit');
                if (croppedInput) croppedInput.value = '';
                
                // Set flag for backend to know we want to remove the image
                // We'll handle this in the form submission
                this.removeProfileFlag = true;
                
                this.showAlert('Profile picture removed. Default image will be used.', 'success');
            }
        },

        advancedSearch(item) {
            if (!this.searchTerm.trim()) return true;
            
            const term = this.searchTerm.toLowerCase();
            const field = this.searchField;
            const type = this.searchType;
            
            if (field === 'all') {
                // Search in all relevant fields
                const searchableFields = [
                    item.trainee_id?.toString().toLowerCase() || '',
                    item.student_number?.toLowerCase() || '',
                    item.lastname?.toLowerCase() || '',
                    item.firstname?.toLowerCase() || '',
                    item.batch?.toLowerCase() || '',
                    item.status?.toLowerCase() || ''
                ];
                
                return searchableFields.some(fieldValue => {
                    return this.matchSearchType(fieldValue, term, type);
                });
            } else {
                // Search in specific field
                let fieldValue = '';
                switch (field) {
                    case 'trainee_id':
                        fieldValue = item.trainee_id?.toString().toLowerCase() || '';
                        break;
                    case 'student_number':
                        fieldValue = item.student_number?.toLowerCase() || '';
                        break;
                    case 'lastname':
                        fieldValue = item.lastname?.toLowerCase() || '';
                        break;
                    case 'firstname':
                        fieldValue = item.firstname?.toLowerCase() || '';
                        break;
                    case 'batch':
                        fieldValue = item.batch?.toLowerCase() || '';
                        break;
                    case 'status':
                        fieldValue = item.status?.toLowerCase() || '';
                        break;
                }
                
                return this.matchSearchType(fieldValue, term, type);
            }
        },

        loadColumnVisibility() {
            const storedVisibility = localStorage.getItem('traineeColumnVisibility');
            if (storedVisibility) {
                try {
                    const parsedVisibility = JSON.parse(storedVisibility);
                    this.columnFilters.forEach((column, index) => {
                        if (parsedVisibility[index] !== undefined) {
                            column.visible = parsedVisibility[index];
                        }
                    });
                } catch (e) {
                    console.error('Error loading column visibility:', e);
                }
            }
        },

        saveColumnVisibility() {
            try {
                const visibilityArray = this.columnFilters.map(column => column.visible);
                localStorage.setItem('traineeColumnVisibility', JSON.stringify(visibilityArray));
            } catch (e) {
                console.error('Error saving column visibility:', e);
            }
        },

        formatTime(timeStr) {
            if (!timeStr) return 'N/A';
            const [hours, minutes] = timeStr.split(':');
            const hour = parseInt(hours);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const displayHour = hour % 12 || 12;
            return `${displayHour}:${minutes} ${ampm}`;
        },

        

        matchSearchType(fieldValue, term, type) {
            switch (type) {
                case 'contains':
                    return fieldValue.includes(term);
                case 'starts':
                    return fieldValue.startsWith(term);
                case 'ends':
                    return fieldValue.endsWith(term);
                case 'exact':
                    return fieldValue === term;
                default:
                    return fieldValue.includes(term);
            }
        },
        
        clearAdvancedFilter() {
            this.searchTerm = '';
            this.searchField = 'all';
            this.searchType = 'contains';
            this.showAdvancedFilter = false;
            this.applyFilters();
        },
        
        toggleColumnVisibility(index) {
            // Update visibility in the columnFilters array
            this.columnFilters[index].visible = !this.columnFilters[index].visible;
        },
        
        resetColumnFilters() {
            this.columnFilters.forEach(column => {
                column.visible = true;
            });
            // Optional: Save immediately when resetting
            this.saveColumnVisibility();
        },
        
        getColumnVisibility(key) {
            const column = this.columnFilters.find(col => col.key === key);
            return column ? column.visible : true;
        },

        efficientTableUpdate(newData) {
            // Only update if data actually changed
            const oldData = JSON.stringify(this.traineeList);
            const newDataStr = JSON.stringify(newData);
            
            if (oldData === newDataStr) {
                console.log('No changes detected, skipping update');
                return false;
            }
            
            // Store the current scroll position
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            // Update the data
            this.traineeList = newData;
            
            // Apply filters and paginate
            const currentPageBeforeRefresh = this.currentPage;
            this.applyFilters(false);
            
            if (currentPageBeforeRefresh <= this.totalPages) {
                this.currentPage = currentPageBeforeRefresh;
            } else if (this.totalPages > 0) {
                this.currentPage = this.totalPages;
            }
            
            this.paginate();
            window.studentList = this.traineeList;
            
            // Restore scroll position
            setTimeout(() => {
                window.scrollTo(0, scrollTop);
            }, 0);
            
            return true;
        },
        
        getTrainee() {
            // Use a background fetch without showing loading
            fetch('get-table-data.php?get_data=trainee')
                .then(response => response.json())
                .then(data => {
                    // Check if data actually changed before updating
                    const oldDataString = JSON.stringify(this.traineeList);
                    const newDataString = JSON.stringify(data);
                    
                    // Only update if data is different
                    if (oldDataString !== newDataString) {
                        // Store the current page before applying filters
                        const currentPageBeforeRefresh = this.currentPage;
                        
                        this.traineeList = data;
                        
                        // Apply filters without resetting the page
                        this.applyFilters(false);
                        
                        // Restore the current page if it's still valid
                        if (currentPageBeforeRefresh <= this.totalPages) {
                            this.currentPage = currentPageBeforeRefresh;
                        } else if (this.totalPages > 0) {
                            // If the old page is no longer valid, go to the last page
                            this.currentPage = this.totalPages;
                        }
                        
                        this.paginate();
                        window.studentList = this.traineeList;
                        
                        console.log('Table updated silently');
                    }
                })
                .catch(error => {
                    console.error('Error fetching trainee:', error);
                });
        },

        init() {
            // Fetch initial data
            this.getTrainee();
        
            // Set interval to refresh student and school data every 10 seconds
            setInterval(() => {
                this.getTrainee();
            }, 3000);  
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

        showAlert(message, type = 'success') {
            this.alertMessage = message;
            this.alertType = type;
            setTimeout(() => this.alertMessage = '', 3000); // Hide alert after 3 seconds
        },

        submitTraineeForm(event) {
            event.preventDefault();
            this.validateForm();

            if (this.hasError) {
                console.log('Form has errors, submission stopped!');
                return;
            }

            // Check if image is selected
            const fileInput = event.target.querySelector('input[name=\'profile\']');
            const hasFile = fileInput?.files?.length > 0;
            const hasCroppedImage = this.croppedImageData;
            
            if (!hasFile && !hasCroppedImage) {
                this.showAlert('Please select a profile picture', 'error');
                return;
            }

            console.log('Trainee ID:', this.trainee_id);
            console.log('Student Number:', this.student_number);
            console.log('Last Name:', this.lastname);
            console.log('First Name:', this.firstname);
            console.log('Has Cropped Image:', !!hasCroppedImage);

            const formData = new FormData(event.target);
            
            // Add cropped image data if available
            if (hasCroppedImage) {
                formData.append('cropped_image', this.croppedImageData);
            }

            fetch('databases/add-trainee.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                this.alertMessage = data.message;
                this.alertType = data.status;

                if (data.status === 'success') {
                    this.modalAdd = false;
                    this.clearFormInput();
                    this.resetCrop();
                    this.getTrainee();
                }

                setTimeout(() => { this.alertMessage = ''; }, 3000);
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'Something went wrong!';
                this.alertType = 'error';
                setTimeout(() => { this.alertMessage = ''; }, 3000);
            });
        },

        submitEditForm(event) {
    event.preventDefault();
    this.validateForm();
    
    if (this.hasError) {
        console.log('Form has errors, submission stopped!');
        return;
    }
    
    const formData = new FormData(event.target);
    
    // Add remove_profile flag if image was removed
    if (this.removeProfileFlag) {
        formData.append('remove_profile', '1');
    }
    
    // Add cropped image data if available (for edit)
    if (this.croppedImageDataEdit) {
        formData.append('cropped_image', this.croppedImageDataEdit);
    }
    
    fetch('databases/edit-trainee.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        console.log('Server Response:', data);
        
        this.alertMessage = data.message;
        this.alertType = data.status;
        
        if (data.status === 'success') {
            this.modalEdit = false;
            this.clearFormInput();
            this.clearFormErrMsg();
            this.resetCropEdit();
            this.removeProfileFlag = false; // Reset flag
            this.getTrainee();
        }
        
        setTimeout(() => { this.alertMessage = ''; }, 3000);
    })
    .catch(error => {
        console.error('Error:', error);
        this.alertMessage = 'Something went wrong!';
        this.alertType = 'error';
        setTimeout(() => { this.alertMessage = ''; }, 3000);
    });
},

        validateForm() {
            this.lastnameErrMsg = [];
            this.firstnameErrMsg = [];
            this.ojtErrMsg = [];
            this.studentErrMsg = [];
            this.batchErrMsg = []; // Initialize batchErrMsg
            this.hasError = false;

            // Last name validation
            if (!/^[a-zA-Z ]*$/.test(this.lastname)) {
                this.hasError = true;
                this.lastnameErrMsg.push('*Last name can only contain letters.');
            }

            // First name validation
            if (!/^[a-zA-Z ]*$/.test(this.firstname)) {
                this.hasError = true;
                this.firstnameErrMsg.push('*First name can only contain letters.');
            }

            // Trainee ID validation
            if (this.trainee_id.trim() !== '' && !/^[0-9]+$/.test(this.trainee_id)) {
                this.hasError = true;
                this.ojtErrMsg.push('*Trainee ID can only contain numbers.');
            }

            // Student Number validation
            if (this.student_number.trim() !== '' && !/^[0-9]+$/.test(this.student_number)) {
                this.hasError = true;
                this.studentErrMsg.push('*Student Number can only contain numbers.');
            }
            
            // Batch validation (optional)
            if (this.batch.trim() !== '' && !/^[a-zA-Z0-9\s-]*$/.test(this.batch)) {
                this.hasError = true;
                this.batchErrMsg.push('*Batch can only contain letters, numbers, spaces, and hyphens.');
            }
        },

        deleteTrainee(trainee) {
            if (!confirm(`Are you sure you want to delete ${trainee.firstname} ${trainee.lastname}?\nAll related time monitoring records will also be deleted.`)) {
                return;
            }

            fetch('databases/delete-trainee.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ trainee_id: trainee.trainee_id }),
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    this.traineeList = this.traineeList.filter(t => t.trainee_id !== trainee.trainee_id);
                    this.applyFilters();
                    this.alertMessage = 'Trainee and related records deleted successfully!';
                    this.alertType = 'success';
                } else {
                    this.alertMessage = result.message || 'Failed to delete Trainee.';
                    this.alertType = 'error';
                }
                setTimeout(() => { this.alertMessage = ''; }, 3000);
            })
            .catch(error => {
                console.error('Error:', error);
                this.alertMessage = 'Something went wrong!';
                this.alertType = 'error';
                setTimeout(() => { this.alertMessage = ''; }, 3000);
            });
        },

        applyFilters(resetPage = true) {
            let filteredList = this.traineeList;
            
            // Apply advanced search if search term exists
            if (this.searchTerm) {
                filteredList = filteredList.filter(item => this.advancedSearch(item));
            }
            
            // Filter by status
            if (this.statusFilter && this.statusFilter !== 'all') {
                filteredList = filteredList.filter(item => 
                    item.status === this.statusFilter
                );
            }
            
            // Sort the list
            if (this.sortBy) {
                filteredList = filteredList.sort((a, b) => {
                    let aValue = a[this.sortBy];
                    let bValue = b[this.sortBy];
                    
                    if (aValue === null || aValue === undefined) aValue = '';
                    if (bValue === null || bValue === undefined) bValue = '';
                    
                    if (aValue < bValue) return this.sortAsc ? -1 : 1;
                    if (aValue > bValue) return this.sortAsc ? 1 : -1;
                    return 0;
                });
            }
            
            if (resetPage) {
                this.currentPage = 1;
            }
            
            this.totalPages = Math.ceil(filteredList.length / this.perPage) || 1;
            this.filteredList = filteredList;
            this.paginate();
        },

        paginate() {
            this.perPage = Number(this.perPage); // Ensure it's always a number

            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;

            console.log('DEBUG - Current Page:', this.currentPage);
            console.log('DEBUG - Per Page:', this.perPage, typeof this.perPage);
            console.log('DEBUG - Start Index:', start, 'End Index:', end);

            this.paginatedList = (this.filteredList || []).slice(start, end); // Fixed: Use empty array if filteredList is undefined
        },

        changePage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                console.log('Changing to Page:', page);
                this.paginate();
            }
        },

        getPaginationRange() {
            let range = [];
            let start = Math.max(1, this.currentPage - 2);
            let end = Math.min(this.totalPages, this.currentPage + 2);

            if (start > 1) range.push(1);
            if (start > 2) range.push('...');

            for (let i = start; i <= end; i++) {
                range.push(i);
            }

            if (end < this.totalPages - 1) range.push('...');
            if (end < this.totalPages) range.push(this.totalPages);

            return range;
        },

        formatDate(dateString) {
            if (!dateString || dateString === '0000-00-00' || dateString === '0000-00-00 00:00:00') {
                return 'N/A';
            }

            const date = new Date(dateString);
            if (isNaN(date)) {
                return 'N/A';
            }

            const options = {
                month: 'long',
                day: 'numeric',
                year: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true,
            };

            // This already includes everything in the correct format
            return date.toLocaleString('en-US', options).replace(',', ' at');
        },

        clearFormErrMsg() {
            this.hasError = false;
            this.lastnameErrMsg = [];
            this.firstnameErrMsg = [];
            this.ojtErrMsg = [];
            this.studentErrMsg = [];
            this.batchErrMsg = []; // Clear batchErrMsg
        },

        clearFormInput() {
            this.lastname = ''; 
            this.firstname = '';
            this.trainee_id = '';
            this.profile = '';
            this.batch = '';
            this.student_number = '';
            this.set_hours = '';
            this.time_in = '07:30';
            this.time_out = '17:00';
            this.lunch_start = '12:00';
            this.lunch_end = '13:00';
            this.allow_overtime = false;
        },

        editTrainee(trainee) {
            this.modalEdit = true;
            this.trainee_id = trainee.trainee_id;
            this.student_number = trainee.student_number;
            this.lastname = trainee.lastname;
            this.firstname = trainee.firstname;
            this.profile_pic = trainee.profile;
            this.batch = trainee.batch || '';
            this.set_hours = trainee.set_hours || '';
            // Load schedule data
            this.time_in = trainee.time_in || '08:00';
            this.time_out = trainee.time_out || '17:00';
            this.lunch_start = trainee.lunch_start || '12:00';
            this.lunch_end = trainee.lunch_end || '13:00';
            this.allow_overtime = trainee.allow_overtime == '1';
        },
        
        // Image cropping methods for Add modal
        handleImageSelect(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            // Validate file type
            if (!file.type.match('image/jpeg') && !file.type.match('image/png')) {
                alert('Please select a valid image file (JPEG or PNG)');
                event.target.value = '';
                return;
            }
            
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size should be less than 5MB');
                event.target.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = (e) => {
                this.selectedImage = e.target.result;
                
                // Initialize cropper
                this.$nextTick(() => {
                    const image = document.getElementById('imageToCrop');
                    if (image) {
                        // Destroy previous cropper instance if exists
                        if (this.cropper) {
                            this.cropper.destroy();
                        }
                        
                        image.src = this.selectedImage;
                        this.cropper = new Cropper(image, {
                            aspectRatio: 1, // Square aspect ratio
                            viewMode: 1,
                            autoCropArea: 0.8,
                            responsive: true,
                            restore: false,
                            guides: true,
                            center: true,
                            highlight: false,
                            cropBoxMovable: true,
                            cropBoxResizable: true,
                            toggleDragModeOnDblclick: false,
                        });
                    }
                });
            };
            reader.readAsDataURL(file);
        },
        
        // Image cropping methods for Edit modal
        handleImageSelectEdit(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            // Validate file type
            if (!file.type.match('image/jpeg') && !file.type.match('image/png')) {
                alert('Please select a valid image file (JPEG or PNG)');
                event.target.value = '';
                return;
            }
            
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size should be less than 5MB');
                event.target.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = (e) => {
                this.selectedImageEdit = e.target.result;
                this.isEditingExistingImage = false; // This is a new image, not editing existing
                
                // Initialize cropper for edit modal
                this.$nextTick(() => {
                    const image = document.getElementById('imageToCropEdit');
                    if (image) {
                        // Destroy previous cropper instance if exists
                        if (this.cropperEdit) {
                            this.cropperEdit.destroy();
                        }
                        
                        image.src = this.selectedImageEdit;
                        this.cropperEdit = new Cropper(image, {
                            aspectRatio: 1, // Square aspect ratio
                            viewMode: 1,
                            autoCropArea: 0.8,
                            responsive: true,
                            restore: false,
                            guides: true,
                            center: true,
                            highlight: false,
                            cropBoxMovable: true,
                            cropBoxResizable: true,
                            toggleDragModeOnDblclick: false,
                        });
                    }
                });
            };
            reader.readAsDataURL(file);
        },
        
        cropImage() {
            if (!this.cropper) {
                alert('Please select an image first');
                return;
            }
            
            // Get cropped canvas
            const canvas = this.cropper.getCroppedCanvas({
                width: 300,
                height: 300,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });
            
            // Convert to data URL
            this.croppedImageUrl = canvas.toDataURL('image/jpeg', 0.9);
            this.croppedImageData = this.croppedImageUrl;
            
            // Set the hidden input value
            document.getElementById('croppedImageInput').value = this.croppedImageData;
            
            this.showAlert('Image cropped successfully!', 'success');
        },
        
        cropImageEdit() {
            if (!this.cropperEdit) {
                alert('Please select an image first');
                return;
            }
            
            // Get cropped canvas
            const canvas = this.cropperEdit.getCroppedCanvas({
                width: 300,
                height: 300,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });
            
            // Convert to data URL
            this.croppedImageUrlEdit = canvas.toDataURL('image/jpeg', 0.9);
            this.croppedImageDataEdit = this.croppedImageUrlEdit;
            
            // Set the hidden input value
            document.getElementById('croppedImageInputEdit').value = this.croppedImageDataEdit;
            
            this.showAlert('Image cropped successfully!', 'success');
        },
        
        rotateImage(degrees) {
            if (this.cropper) {
                this.cropper.rotate(degrees);
            }
        },
        
        rotateImageEdit(degrees) {
            if (this.cropperEdit) {
                this.cropperEdit.rotate(degrees);
            }
        },
        
        resetCrop() {
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
            this.selectedImage = null;
            this.croppedImageUrl = '';
            this.croppedImageData = '';
            const fileInput = document.getElementById('profileInput');
            if (fileInput) fileInput.value = '';
            
            const croppedInput = document.getElementById('croppedImageInput');
            if (croppedInput) croppedInput.value = '';
        },
        
        resetCropEdit() {
            if (this.cropperEdit) {
                this.cropperEdit.destroy();
                this.cropperEdit = null;
            }
            
            if (this.isEditingExistingImage) {
                // If we were editing existing image, revert to original
                this.selectedImageEdit = null;
                this.croppedImageUrlEdit = '';
                this.croppedImageDataEdit = '';
                this.isEditingExistingImage = false;
                
                // Restore original profile picture
                this.profile_pic = this.originalProfilePic;
            } else {
                // If we were uploading new image, clear everything
                this.selectedImageEdit = null;
                this.croppedImageUrlEdit = '';
                this.croppedImageDataEdit = '';
                const fileInput = document.getElementById('profileInputEdit');
                if (fileInput) fileInput.value = '';
            }
            
            const croppedInput = document.getElementById('croppedImageInputEdit');
            if (croppedInput) croppedInput.value = '';
        },

        toggleAll() {
            if (this.selectAll) {
                // Use the already filtered list from applyFilters()
                let filteredTraineeIds = this.filteredList.map(trainee => trainee.trainee_id);
                
                // Merge selected trainee, avoiding duplicates
                this.selectedTrainees = [...new Set([...this.selectedTrainees, ...filteredTraineeIds])];
            } else {
                // Deselect only filtered trainee, keep selections from other pages
                let filteredTraineeIds = this.filteredList.map(trainee => trainee.trainee_id);
                
                this.selectedTrainees = this.selectedTrainees.filter(id => !filteredTraineeIds.includes(id));
            }
        },

        toggleSelection(trainee_id) {
            if (this.selectedTrainees.includes(trainee_id)) {
                this.selectedTrainees = this.selectedTrainees.filter(id => id !== trainee_id);
            } else {
                this.selectedTrainees.push(trainee_id);
            }
        },

        deleteSelectedTrainees() {
            if (this.selectedTrainees.length === 0) {
            console.warn('No Trainee selected for deletion.');
            return;
            }

            console.log('Sending trainee_id:', JSON.stringify(this.selectedTrainees));

            if (!confirm(`Are you sure you want to delete ${this.selectedTrainees.length} trainee(s)?`)) return;

            fetch('databases/deleted-selected-trainee.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `trainee_id=${encodeURIComponent(JSON.stringify(this.selectedTrainees))}`
            })
            .then(response => response.text())
            .then(text => {
                console.log('Raw Server Response:', text);
                let data;

                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Failed to parse JSON:', e);
                    this.showAlert('Invalid JSON response from server.', 'error');
                    return;
                }

                console.log('Parsed Server Response:', data);

                if (data.status === 'success') {
                    this.traineeList = this.traineeList.filter(t => !this.selectedTrainees.includes(t.trainee_id));
                    this.selectedTrainees = [];
                    this.applyFilters();
                    this.selectAll = false;
                    this.showAlert('trainee(s) deleted successfully.', 'success', 'text-xs');
                } else {
                    this.showAlert(data.message || 'Failed to delete selected trainee(s).', 'error');
                }
            })
            .catch(error => {
                console.error('Bulk Delete Error:', error);
                this.showAlert('An error occurred while deleting.', 'error');
            });
        },

        formatHours(decimalHours) {
            if (decimalHours === null || decimalHours === undefined) return '0 hrs';
            
            const hours = Math.floor(decimalHours);
            const minutes = Math.round((decimalHours % 1) * 60);
            
            let result = '';
            
            if (hours > 0) {
                result += hours === 1 ? `${hours} hr` : `${hours} hrs`;
            }
            
            if (minutes > 0) {
                if (hours > 0) result += ' and ';
                result += minutes === 1 ? `${minutes} min` : `${minutes} mins`;
            }
            
            // If both hours and minutes are 0
            if (result === '') {
                return '0 hrs';
            }
            
            return result;
        }

    }" x-init="getTrainee(); loadColumnVisibility();" x-cloak>

    <div>
        <!-- Modal Blocker - This goes BEFORE the main content -->
        <div class="fixed inset-0 bg-black bg-opacity-50 z-40 backdrop-blur-sm transition-opacity duration-300"
            x-show="modalAdd || modalEdit || alertMessage"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
        </div>
        
        <!-- Main Content Container - This will be blurred when modals are open -->
        <div class="flex h-screen w-full" x-data="{ open: true }" :class="{'blur-sm': modalAdd || modalEdit || alertMessage || showColumnFilter}">
            <!-- sidebar-->
            <?php include 'templates/sidebar.php'; ?>

            <!-- Content -->
            <div class="w-full duration-500 transition-all" x-bind:class="open ? 'ml-72' : 'ml-24'" x-cloak>
                <!-- Header -->
                <div class="sticky top-0 z-30 bg-white shadow-md">
                    <?php include 'templates/header.php'; ?>
                </div>
                
                
                <!-- Main Content -->
                <div class="px-10 w-full mt-4 animate__animated animate__fadeIn">
    <div class="flex flex-col">
        <div class="flex flex-col mb-2">
            <!-- Title and update indicator -->
            <div class="flex items-center">
                <span class="text-lg font-semibold animate__animated animate__fadeInLeft">TRAINEE INFORMATION</span>
                <div x-data="{ lastUpdate: new Date(), updating: false }" 
                    x-init="setInterval(() => {
                        updating = true;
                        setTimeout(() => updating = false, 1000);
                        lastUpdate = new Date();
                    }, 10000)"
                    class="text-sm text-gray-500 flex items-center gap-2 ml-auto">
                    <i x-show="updating" class="fas fa-sync-alt text-blue-500 animate-spin text-xs"></i>
                    <span x-text="'Last updated: ' + lastUpdate.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})"></span>
                    
                </div>
            </div>
        </div>

        <div class="rounded-xl overflow-x-auto p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-xl mt-5 mb-8 animate__animated animate__fadeInUp">
            <!-- Search and Filter Section -->
            <div class="flex items-center justify-between gap-4 mb-4">
    <!-- Left Section: Search and Filters -->
    <div class="flex items-center gap-4">
        <!-- Search -->
        <div class="relative flex items-center animate__animated animate__fadeInLeft">
            <input type="text" 
                   class="border shadow-lg h-10 rounded-full pl-10 pr-4 border-gray-300 focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300 w-64" 
                   id="search" 
                   name="search" 
                   x-model="searchTerm" 
                   @input="applyFilters" 
                   placeholder="Search...">
            <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-3 text-gray-400 text-sm"></i>
        </div>

        <!-- Show per page -->
        <div class="animate__animated animate__fadeInLeft animate__delay-100ms flex items-center">
            <label for="perPageSelect" class="font-medium text-gray-700 mr-2">Show:</label>
            <select id="perPageSelect" 
                    name="perPage" 
                    x-model="perPage" 
                    @change="applyFilters()"
                    class="h-10 border px-3  focus:ring-1 focus:ring-blue-400 outline-none rounded-lg transition-all duration-300">
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="20">20</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>

        <!-- Status Filter -->
        <div class="animate__animated animate__fadeInLeft animate__delay-200ms">
            <select id="statusFilterSelect" 
                    name="statusFilter" 
                    x-model="statusFilter" 
                    @change="applyFilters()"
                    class="h-10 border px-4  focus:ring-1 focus:ring-blue-400 outline-none rounded-lg transition-all duration-300">
                <option value="all">All Status</option>
                <option value="Evaluating">Evaluating</option>
                <option value="On Going">On Going</option>
                <option value="Complete">Complete</option>
                <option value="Passed">Passed</option>
                <option value="Failed">Failed</option>
            </select>
        </div>
    </div>
    
    <!-- Right Section: Action Buttons (Grouped - All Same Size) -->
    <div class="flex items-center gap-3 animate__animated animate__fadeIn">
        <!-- Column Filter Button -->
        <button type="button"
                @click="showColumnFilter = true"
                class="h-10 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg border border-gray-300 transition-all duration-300 flex items-center gap-2 hover:shadow-md">
            <i class="fas fa-columns"></i>
            <span class="font-medium">Columns</span>
        </button>
        
        <!-- Export Button -->
        <button type="button" 
                class="h-10 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow-lg transition-all duration-300 flex items-center gap-2 hover:scale-105 hover:shadow-xl"
                onclick="exportToExcel()">
            <i class="fa-solid fa-cloud-arrow-down"></i>
            <span class="font-medium">Export</span>
        </button>
        
        <!-- Add New Trainee Button -->
        <button class="h-10 px-4 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow-lg transition-all duration-300 flex items-center gap-2 hover:scale-105 hover:shadow-xl"
            x-on:click="modalAdd = true, clearFormInput(), resetCrop()">
            <i class="fas fa-user-plus"></i>
            <span class="font-medium">ADD TRAINEE</span>
        </button>
    </div>
</div>

            <!-- Table -->
            <table class="w-full border-separate border-spacing-0" id="studentTable">
                <thead class="sticky top-0 z-10 bg-gray-50 border-b border-gray-200">
                    <tr class="text-gray-700">
                        <!-- Select Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider rounded-tl-lg transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('select') }">
                            <div class="flex justify-center">
                                <input type="checkbox" 
                                    x-model="selectAll" 
                                    @change="toggleAll()"
                                    :checked="paginatedList.length > 0 && paginatedList.every(t => selectedTrainees.includes(t.trainee_id))"
                                    class="h-4 w-4 text-blue-600 rounded border-gray-300">
                            </div>
                        </th>
                        
                        <!-- Profile Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('profile') }">
                            Profile
                        </th>
                        
                        <!-- Trainee ID Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('trainee_id') }"
                            @click="setSort('trainee_id')">
                            <div class="flex items-center justify-center gap-1 cursor-pointer hover:bg-gray-100 rounded p-1">
                                <span>Trainee ID</span>
                                <i class="fa-solid text-xs text-gray-400 transition-transform duration-200"
                                :class="{
                                    'fa-sort': sortBy !== 'trainee_id',
                                    'fa-sort-up': sortBy === 'trainee_id' && sortAsc,
                                    'fa-sort-down': sortBy === 'trainee_id' && !sortAsc
                                }"></i>
                            </div>
                        </th>
                        
                        <!-- Student No. Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('student_number') }"
                            @click="setSort('student_number')">
                            <div class="flex items-center justify-center gap-1 cursor-pointer hover:bg-gray-100 rounded p-1">
                                <span>Student No.</span>
                                <i class="fa-solid text-xs text-gray-400 transition-transform duration-200"
                                :class="{
                                    'fa-sort': sortBy !== 'student_number',
                                    'fa-sort-up': sortBy === 'student_number' && sortAsc,
                                    'fa-sort-down': sortBy === 'student_number' && !sortAsc
                                }"></i>
                            </div>
                        </th>
                        
                        <!-- Last Name Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('lastname') }"
                            @click="setSort('lastname')">
                            <div class="flex items-center justify-center gap-1 cursor-pointer hover:bg-gray-100 rounded p-1">
                                <span>Last Name</span>
                                <i class="fa-solid text-xs text-gray-400 transition-transform duration-200"
                                :class="{
                                    'fa-sort': sortBy !== 'lastname',
                                    'fa-sort-up': sortBy === 'lastname' && sortAsc,
                                    'fa-sort-down': sortBy === 'lastname' && !sortAsc
                                }"></i>
                            </div>
                        </th>
                        
                        <!-- First Name Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('firstname') }"
                            @click="setSort('firstname')">
                            <div class="flex items-center justify-center gap-1 cursor-pointer hover:bg-gray-100 rounded p-1">
                                <span>First Name</span>
                                <i class="fa-solid text-xs text-gray-400 transition-transform duration-200"
                                :class="{
                                    'fa-sort': sortBy !== 'firstname',
                                    'fa-sort-up': sortBy === 'firstname' && sortAsc,
                                    'fa-sort-down': sortBy === 'firstname' && !sortAsc
                                }"></i>
                            </div>
                        </th>
                        
                        <!-- Status Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('status') }">
                            Status
                        </th>
                        
                        <!-- Hours Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('hours') }">
                            Hours
                        </th>
                        
                        <!-- Batch Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('batch') }">
                            Batch
                        </th>

                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('schedule') }">
                            Schedule
                        </th>
                        
                        <!-- Date Created Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('created_at') }"
                            @click="setSort('created_at')">
                            <div class="flex items-center justify-center gap-1 cursor-pointer hover:bg-gray-100 rounded p-1">
                                <span>Date Created</span>
                                <i class="fa-solid text-xs text-gray-400 transition-transform duration-200"
                                :class="{
                                    'fa-sort': sortBy !== 'created_at',
                                    'fa-sort-up': sortBy === 'created_at' && sortAsc,
                                    'fa-sort-down': sortBy === 'created_at' && !sortAsc
                                }"></i>
                            </div>
                        </th>
                        
                        <!-- Actions Column -->
                        <th class="p-3 text-center text-xs font-semibold uppercase tracking-wider rounded-tr-lg transition-all duration-300"
                            :class="{ 'hidden': !getColumnVisibility('actions') }">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    <template x-if="paginatedList.length === 0">
                        <tr>
                            <td colspan="11" class="p-6 text-center text-gray-500">
                                <div class="flex flex-col items-center justify-center py-8">
                                    <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                    <p class="text-gray-600 font-medium">No data available</p>
                                    <p class="text-sm text-gray-500 mt-1">Add trainees to see them listed here</p>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-for="(trainee, index) in paginatedList" :key="trainee.trainee_id">
                        <tr class="hover:bg-gray-50 transition-all duration-150 ease-in-out"
                            :class="{
                                'bg-gray-50/50': index % 2 === 0,
                                'text-gray-400': trainee.is_hidden === '1'
                            }">
                            
                            <!-- Select Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="[{ 'hidden': !getColumnVisibility('select') }, { 'rounded-bl-lg': index === paginatedList.length - 1 }]">
                                <div class="flex justify-center">
                                    <input type="checkbox" 
                                        @click="toggleSelection(trainee.trainee_id)"
                                        :checked="selectedTrainees.includes(trainee.trainee_id)"
                                        :disabled="trainee.is_hidden === '1'"
                                        class="h-4 w-4 text-blue-600 rounded border-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-150">
                                </div>
                            </td>
                            
                            <!-- Profile Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('profile') }">
                                <div class="flex justify-center">
                                    <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-gray-200 shadow-sm">
                                        <img :src="trainee.profile || 'images/default-profile.jpg'" 
                                            alt="Profile" 
                                            class="w-full h-full object-cover">
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Trainee ID Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('trainee_id') }">
                                <span class="font-mono text-sm font-medium transition-colors duration-150" x-text="trainee.trainee_id"></span>
                            </td>
                            
                            <!-- Student Number Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('student_number') }">
                                <span class="text-sm font-medium transition-colors duration-150" x-text="trainee.student_number"></span>
                            </td>
                            
                            <!-- Last Name Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('lastname') }">
                                <span class="text-sm transition-colors duration-150" x-text="trainee.lastname"></span>
                            </td>
                            
                            <!-- First Name Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('firstname') }">
                                <span class="text-sm transition-colors duration-150" x-text="trainee.firstname"></span>
                            </td>
                            
                            <!-- Status Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('status') }">
                                <div class="flex justify-center">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold transition-all duration-150"
                                        :class="{
                                            'bg-green-100 text-green-800': trainee.status === 'Complete',
                                            'bg-orange-100 text-orange-800': trainee.status === 'Passed',
                                            'bg-red-100 text-red-800': trainee.status === 'Failed',
                                            'bg-blue-100 text-blue-800': trainee.status === 'On Going',
                                            'bg-gray-100 text-gray-800': trainee.status === 'Evaluating' || !trainee.status
                                        }"
                                        x-text="trainee.status || 'Evaluating'"></span>
                                </div>
                            </td>
                            
                            <!-- Hours Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('hours') }">
                                <span class="text-sm font-medium text-gray-700 transition-colors duration-150" 
                                    x-text="formatHours(trainee.set_hours)"></span>
                            </td>
                            
                            <!-- Batch Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('batch') }">
                                <span class="text-sm transition-colors duration-150" x-text="trainee.batch || 'N/A'"></span>
                            </td>

                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('schedule') }">
                                <div class="flex flex-col text-xs" x-show="trainee.time_in && trainee.time_out">
                                    <span class="font-medium" x-text="formatTime(trainee.time_in) + ' - ' + formatTime(trainee.time_out)"></span>
                                    <span class="text-gray-500" x-text="trainee.allow_overtime == '1' ? 'OT Allowed' : ''"></span>
                                </div>
                                <span x-show="!trainee.time_in || !trainee.time_out" class="text-gray-400">N/A</span>
                            </td>
                            
                            <!-- Date Created Cell -->
                            <td class="p-3 text-center transition-all duration-300"
                                :class="{ 'hidden': !getColumnVisibility('created_at') }">
                                <span class="text-sm text-gray-600 transition-colors duration-150" x-text="formatDate(trainee.created_at)"></span>
                            </td>
                            
                            <!-- Actions Cell -->
                            <td class="p-3 text-center rounded-br-lg transition-all duration-300"
                                :class="[{ 'hidden': !getColumnVisibility('actions') }, { 'rounded-br-lg': index === paginatedList.length - 1 }]">
                                <div class="flex items-center justify-center gap-1" x-data="{ dropdownOpen: false }">
                                    <!-- Edit Button -->
                                    <button
                                        class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all duration-200 ease-in-out focus:outline-none focus:ring-1 focus:ring-blue-500 focus:ring-offset-1"
                                        :class="{
                                            'opacity-50 cursor-not-allowed': trainee.is_hidden === '1'
                                        }"
                                        @click="if (trainee.is_hidden !== '1') {
                                            modalEdit = true;
                                            trainee_id = trainee.trainee_id;
                                            student_number = trainee.student_number;
                                            lastname = trainee.lastname;
                                            firstname = trainee.firstname;
                                            profile_pic = trainee.profile;
                                            batch = trainee.batch;
                                        }"
                                        :disabled="trainee.is_hidden === '1'"
                                        title="Edit">
                                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <button 
                                        class="p-1.5 text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all duration-200 ease-in-out focus:outline-none focus:ring-1 focus:ring-red-500 focus:ring-offset-1"
                                        :class="{
                                            'opacity-50 cursor-not-allowed': trainee.is_hidden === '1'
                                        }"
                                        @click.prevent="if (trainee.is_hidden !== '1') deleteTrainee(trainee)"
                                        :disabled="trainee.is_hidden === '1'"
                                        title="Delete">
                                        <i class="fa-solid fa-trash text-sm"></i>
                                    </button>

                                    <!-- Status Dropdown -->
                                    <div class="relative">
                                        <button
                                            class="p-1.5 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-all duration-200 ease-in-out focus:outline-none focus:ring-1 focus:ring-gray-500 focus:ring-offset-1"
                                            :class="{
                                                'opacity-50 cursor-not-allowed': trainee.is_hidden === '1'
                                            }"
                                            @click="if (trainee.is_hidden !== '1') dropdownOpen = !dropdownOpen"
                                            :disabled="trainee.is_hidden === '1'"
                                            title="Change Status">
                                            <i class="fa-solid fa-ellipsis-vertical text-sm"></i>
                                        </button>
                                        
                                        <!-- Dropdown Menu -->
                                        <div x-show="dropdownOpen" 
                                            @click.away="dropdownOpen = false"
                                            x-transition:enter="transition ease-out duration-200"
                                            x-transition:enter-start="opacity-0 scale-95"
                                            x-transition:enter-end="opacity-100 scale-100"
                                            x-transition:leave="transition ease-in duration-150"
                                            x-transition:leave-start="opacity-100 scale-100"
                                            x-transition:leave-end="opacity-0 scale-95"
                                            class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl border border-gray-200 z-50 overflow-hidden shadow-2xl">
                                            <div class="py-1">
                                                <div class="px-4 py-2 text-xs font-semibold text-gray-500 bg-gray-50 border-b border-gray-100">
                                                    Change Status
                                                </div>
                                                <template x-for="status in ['Complete', 'Passed', 'Failed', 'On Going', 'Evaluating']" :key="status">
                                                    <button
                                                        class="w-full text-left px-4 py-2.5 text-sm hover:bg-gray-50 transition-colors duration-150 flex items-center gap-2 focus:outline-none focus:bg-gray-100"
                                                        @click="updateStatus(trainee.trainee_id, status); dropdownOpen = false">
                                                        <span class="w-2 h-2 rounded-full"
                                                            :class="{
                                                                'bg-green-500': status === 'Complete',
                                                                'bg-orange-500': status === 'Passed',
                                                                'bg-red-500': status === 'Failed',
                                                                'bg-blue-500': status === 'On Going',
                                                                'bg-gray-400': status === 'Evaluating'
                                                            }"></span>
                                                        <span :class="{
                                                            'text-green-600': status === 'Complete',
                                                            'text-orange-600': status === 'Passed',
                                                            'text-red-600': status === 'Failed',
                                                            'text-blue-600': status === 'On Going',
                                                            'text-gray-600': status === 'Evaluating'
                                                        }" x-text="status"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="flex justify-between items-center p-4 mt-4">
                <!-- Showing Items Text -->
                <span class="text-sm text-gray-600"
                    x-text="'Showing ' + (paginatedList.length === 0 ? 0 : ((currentPage - 1) * perPage + 1)) + 
                ' to ' + (paginatedList.length === 0 ? 0 : Math.min(currentPage * perPage, filteredList.length)) + 
                ' of ' + filteredList.length + ' entries'">
                </span>

                <div class="flex items-center gap-4">
                    <!-- Delete Selected Button -->
                    <div x-show="selectedTrainees.length > 0 && paginatedList.length > 0"
                         class="flex items-center gap-3 animate__animated animate__fadeIn">
                        <span x-text="selectedTrainees.length + ' record(s) selected'" class="font-medium text-gray-700"></span>
                        <button type="button" 
                                class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg shadow-md transition-all duration-300 transform hover:scale-105"
                                x-on:click="deleteSelectedTrainees()">
                            Delete Selected
                        </button>
                    </div>

                    <!-- Pagination Controls -->
                    <div class="flex items-center space-x-1">
                        <button type="button" @click="changePage(currentPage - 1)"
                            :disabled="currentPage === 1"
                            class="px-3 py-2 rounded-lg border bg-gray-50 text-gray-700 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-300">
                            <i class="fas fa-chevron-left"></i>
                        </button>

                        <template x-for="page in getPaginationRange()" :key="page">
                            <button type="button" @click="changePage(page)"
                                class="px-4 py-2 rounded-lg border transition-all duration-300"
                                :class="{
                                    'bg-blue-600 text-white font-semibold shadow-md': currentPage === page, 
                                    'bg-white text-gray-700 hover:bg-gray-100': currentPage !== page
                                }"
                                x-text="page"></button>
                        </template>

                        <button type="button" @click="changePage(currentPage + 1)"
                            :disabled="currentPage === totalPages"
                            class="px-3 py-2 rounded-lg border bg-gray-50 text-gray-700 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-300">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

            </div>
        </div>

        <!-- Centered Alert Box with Check Icon for Success -->
        <div x-show="alertMessage"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-75"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-75"
            class="fixed inset-0 flex items-center justify-center z-50">

            <div class="flex flex-col items-center gap-4 p-8 w-96 rounded-2xl shadow-2xl bg-white animate__animated animate__bounceIn"
                :class="alertType === 'success' ? 'border-l-4 border-green-500' : 'border-l-4 border-red-500'">

                <!-- Font Awesome Icon -->
                <template x-if="alertType === 'success'">
                    <div class="flex flex-col items-center gap-3">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fa-regular fa-circle-check text-3xl text-green-600 animate__animated animate__bounce"></i>
                        </div>
                        <span class="font-bold text-2xl text-green-600">Success</span>
                    </div>
                </template>
                
                <template x-if="alertType === 'error'">
                    <div class="flex flex-col items-center gap-3">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                            <i class="fa-regular fa-circle-xmark text-3xl text-red-600 animate__animated animate__shakeX"></i>
                        </div>
                        <span class="font-bold text-2xl text-red-600">Error</span>
                    </div>
                </template>

                <!-- Alert Message -->
                <span class="text-lg font-semibold text-center" x-text="alertMessage"></span>
                
                <!-- Progress Bar -->
                <div class="w-full h-1 bg-gray-200 rounded-full overflow-hidden mt-2">
                    <div class="h-full bg-green-500 animate-[progress_3s_linear]"
                         :class="alertType === 'success' ? 'bg-green-500' : 'bg-red-500'"></div>
                </div>
            </div>
        </div>

        <!-- Add Trainee Modal -->
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[55%] max-h-[90vh] bg-white rounded-2xl shadow-2xl z-50 overflow-hidden"
            x-show="modalAdd"
            x-on:click.outside="modalAdd = false; clearFormInput(); clearFormErrMsg(); resetCrop()"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            x-cloak>

            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-8 pt-8 pb-6 text-white">
                <h1 class="font-bold text-2xl mb-2 flex items-center gap-3">
                    <i class="fas fa-user-plus"></i>
                    ADD NEW TRAINEE
                </h1>
                <p class="text-blue-100">Fill in the trainee details below</p>
            </div>

            <!-- Scrollable Content -->
            <div class="relative px-8 overflow-y-auto custom-scrollbar" style="max-height: calc(90vh - 120px); padding-bottom: 2.5rem;">
                <form @submit.prevent="submitTraineeForm" x-ref="traineeAddForm" enctype="multipart/form-data">

                    <div class="grid grid-cols-2 gap-8 mt-6">
                        <!-- Left Column - Form Fields -->
                        <div class="space-y-5">
                            <!-- Trainee ID -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft">
                                <label for="trainee_id" class="font-semibold text-gray-700">Trainee ID</label>
                                <input type="text" 
                                       id="trainee_id" 
                                       name="trainee_id" 
                                       placeholder="Enter Trainee ID"
                                       x-model="trainee_id"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="ojtErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="ojtErrMsg.length > 0">
                                    <template x-for="error in ojtErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Student Number -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-100ms">
                                <label for="student_number" class="font-semibold text-gray-700">Student Number</label>
                                <input type="text" 
                                       id="student_number" 
                                       name="student_number" 
                                       placeholder="Enter Student Number"
                                       x-model="student_number"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="studentErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="studentErrMsg.length > 0">
                                    <template x-for="error in studentErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Last Name -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-200ms">
                                <label for="lastname" class="font-semibold text-gray-700">Last Name</label>
                                <input type="text" 
                                       id="lastname" 
                                       name="lastname" 
                                       placeholder="Enter Last Name"
                                       x-model="lastname"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="lastnameErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="lastnameErrMsg.length > 0">
                                    <template x-for="error in lastnameErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- First Name -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-300ms">
                                <label for="firstname" class="font-semibold text-gray-700">First Name</label>
                                <input type="text" 
                                       id="firstname" 
                                       name="firstname" 
                                       placeholder="Enter First Name"
                                       x-model="firstname"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="firstnameErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="firstnameErrMsg.length > 0">
                                    <template x-for="error in firstnameErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Batch -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-400ms">
                                <label for="batch" class="font-semibold text-gray-700">Batch</label>
                                <input type="text" 
                                       id="batch" 
                                       name="batch" 
                                       placeholder="Enter Batch"
                                       x-model="batch"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="batchErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="batchErrMsg.length > 0">
                                    <template x-for="error in batchErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Hours Input -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-500ms">
                                <label for="set_hours" class="font-semibold text-gray-700">Required Hours</label>
                                <input type="number" 
                                       id="set_hours" 
                                       name="set_hours" 
                                       min="0" 
                                       step="0.5"
                                       x-model="set_hours"
                                       class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       placeholder="Enter Required Hours">
                            </div>
                            <div class="space-y-5">
                            <!-- Schedule Section -->
                            <div class="pt-4 border-t border-gray-200">
                                <h3 class="font-bold text-lg text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-clock text-blue-600"></i>
                                    Work Schedule
                                </h3>
                                
                                <!-- Time In / Time Out -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <!-- Time In -->
                                    <div class="flex flex-col gap-2">
                                        <label for="time_in" class="font-semibold text-gray-700">Time In</label>
                                        <input type="time" 
                                            id="time_in" 
                                            name="time_in" 
                                            x-model="time_in"
                                            class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                    </div>
                                    
                                    <!-- Time Out -->
                                    <div class="flex flex-col gap-2">
                                        <label for="time_out" class="font-semibold text-gray-700">Time Out</label>
                                        <input type="time" 
                                            id="time_out" 
                                            name="time_out" 
                                            x-model="time_out"
                                            class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                    </div>
                                </div>
                                
                                <!-- Lunch Break -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <!-- Lunch Start -->
                                    <div class="flex flex-col gap-2">
                                        <label for="lunch_start" class="font-semibold text-gray-700">Lunch Start</label>
                                        <input type="time" 
                                            id="lunch_start" 
                                            name="lunch_start" 
                                            x-model="lunch_start"
                                            class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                    </div>
                                    
                                    <!-- Lunch End -->
                                    <div class="flex flex-col gap-2">
                                        <label for="lunch_end" class="font-semibold text-gray-700">Lunch End</label>
                                        <input type="time" 
                                            id="lunch_end" 
                                            name="lunch_end" 
                                            x-model="lunch_end"
                                            class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                    </div>
                                </div>
                                
                                <!-- Overtime Option -->
                                <div class="flex items-center gap-3 mb-4">
                                    <input type="checkbox" 
                                        id="allow_overtime" 
                                        name="allow_overtime" 
                                        x-model="allow_overtime"
                                        class="h-5 w-5 text-blue-600 rounded border-gray-300">
                                    <label for="allow_overtime" class="font-semibold text-gray-700">Allow Overtime</label>
                                    <span class="text-sm text-gray-500 ml-auto">
                                        <i class="fas fa-info-circle text-blue-500"></i>
                                        Trainee can work beyond scheduled time
                                    </span>
                                </div>
                                
                                <!-- Schedule Summary -->
                                <div x-show="time_in && time_out" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <h4 class="font-semibold text-blue-800 mb-2">Schedule Summary:</h4>
                                    <div class="grid grid-cols-2 gap-2 text-sm">
                                        <div class="text-gray-700">Total Hours:</div>
                                        <div class="font-medium" x-text="calculateTotalHours()"></div>
                                        
                                        <div class="text-gray-700">Lunch Break:</div>
                                        <div class="font-medium" x-text="lunch_start && lunch_end ? formatTimeRange(lunch_start, lunch_end) : '1 hour'"></div>
                                        
                                        <div class="text-gray-700">Overtime:</div>
                                        <div class="font-medium" x-text="allow_overtime ? 'Allowed' : 'Not Allowed'"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>

                        <!-- Right Column - Profile Picture with Crop -->
                        <div class="space-y-5 animate__animated animate__fadeInRight">
                            <!-- Profile Picture Input -->
                            <div class="flex flex-col gap-2">
                                <label for="profileInput" class="font-semibold text-gray-700">Profile Picture</label>
                                <div class="relative">
                                    <input type="file" 
                                           id="profileInput" 
                                           name="profile" 
                                           accept=".jpeg,.jpg,.png"
                                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-all duration-300"
                                           @change="handleImageSelect($event)"
                                           required>
                                </div>
                                
                                <!-- Hidden input to store cropped image data -->
                                <input type="hidden" 
                                       id="croppedImageInput" 
                                       name="cropped_image">
                            </div>

                            <!-- Image Preview and Crop Area -->
                            <div x-show="selectedImage" class="space-y-4 animate__animated animate__fadeIn">
                                <!-- Image Preview Container -->
                                <div class="border-2 border-dashed border-blue-300 rounded-xl p-4 bg-blue-50">
                                    <div class="text-center mb-3">
                                        <span class="font-medium text-blue-700">Preview & Crop Area</span>
                                        <p class="text-sm text-blue-600">Drag to adjust the crop box</p>
                                    </div>
                                    
                                    <!-- Image Container for Cropper -->
                                    <div class="flex justify-center">
                                        <img id="imageToCrop" class="max-h-64 max-w-full rounded-lg shadow-md" alt="Image to crop">
                                    </div>
                                </div>

                                <!-- Preview of Cropped Image -->
                                <div x-show="croppedImageUrl" 
                                     class="border-2 border-green-300 rounded-xl p-4 bg-green-50 animate__animated animate__fadeInUp">
                                    <div class="text-center mb-3">
                                        <span class="font-medium text-green-700">Cropped Preview</span>
                                        <p class="text-sm text-green-600">This is how the image will appear</p>
                                    </div>
                                    <div class="flex justify-center">
                                        <img :src="croppedImageUrl" alt="Cropped Preview" 
                                             class="w-32 h-32 object-cover rounded-full border-4 border-white shadow-xl">
                                    </div>
                                </div>

                                <!-- Crop Controls -->
                                <div x-show="selectedImage" class="flex gap-2 justify-center animate__animated animate__fadeInUp">
                                    <button type="button" 
                                            id="cropButton"
                                            @click="cropImage()"
                                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 shadow-md transition-all duration-300 transform hover:scale-105">
                                        <i class="fas fa-crop mr-2"></i>Crop Image
                                    </button>
                                    <button type="button" 
                                            id="rotateLeftButton"
                                            @click="rotateImage(-90)"
                                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-md transition-all duration-300 transform hover:scale-105">
                                        <i class="fas fa-rotate-left mr-2"></i>Rotate Left
                                    </button>
                                    <button type="button" 
                                            id="rotateRightButton"
                                            @click="rotateImage(90)"
                                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-md transition-all duration-300 transform hover:scale-105">
                                        <i class="fas fa-rotate-right mr-2"></i>Rotate Right
                                    </button>
                                    <button type="button" 
                                            id="resetCropButton"
                                            @click="resetCrop()"
                                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 shadow-md transition-all duration-300 transform hover:scale-105">
                                        <i class="fas fa-redo mr-2"></i>Reset
                                    </button>
                                </div>
                            </div>

                            <!-- Instruction when no image is selected -->
                            <div x-show="!selectedImage" 
                                 class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center bg-gray-50 animate__animated animate__pulse animate__infinite">
                                <i class="fas fa-image text-5xl text-gray-300 mb-4"></i>
                                <p class="text-gray-600 font-medium">Select an image to crop</p>
                                <p class="text-sm text-gray-500 mt-2">Supported formats: JPG, PNG (Max 5MB)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-4 mt-10 mb-6">
                        <button type="button"
                                id="cancelAddButton"
                                class="px-8 py-3 text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-lg transition-all duration-300 transform hover:scale-105 flex items-center gap-2"
                                x-on:click="modalAdd = false; clearFormInput(); clearFormErrMsg(); resetCrop()">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>
                        <button type="submit"
                                id="submitAddButton"
                                class="px-8 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow-lg transition-all duration-300 transform hover:scale-105 flex items-center gap-2">
                            <i class="fas fa-check"></i>
                            Add Trainee
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Trainee Modal -->
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[55%] max-h-[90vh] bg-white rounded-2xl shadow-2xl z-50 overflow-hidden"
            x-show="modalEdit"
            x-on:click.outside="modalEdit = false; clearFormInput(); clearFormErrMsg(); resetCropEdit()"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            x-cloak>

            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-8 pt-8 pb-6 text-white">
                <h1 class="font-bold text-2xl mb-2 flex items-center gap-3">
                    <i class="fas fa-user-edit"></i>
                    EDIT TRAINEE
                </h1>
                <p class="text-blue-100">Update trainee details below</p>
            </div>

            <!-- Scrollable Content -->
            <div class="relative px-8 overflow-y-auto custom-scrollbar" style="max-height: calc(90vh - 120px); padding-bottom: 2.5rem;">
                <form @submit.prevent="submitEditForm" x-ref="traineeEditForm" enctype="multipart/form-data">
                    <input type="hidden" 
                           id="edit_trainee_id" 
                           name="trainee_id" 
                           x-model="trainee_id">
                    
                    <div class="grid grid-cols-2 gap-8 mt-6">
                        <!-- Left Column - Form Fields -->
                        <div class="space-y-5">
                            <!-- Trainee ID (Read-only) -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft">
                                <label for="trainee_id_display" class="font-semibold text-gray-700">Trainee ID</label>
                                <input type="text" 
                                       id="trainee_id_display" 
                                       name="trainee_id_display" 
                                       placeholder="Trainee ID"
                                       x-model="trainee_id"
                                       class="pl-4 p-3 border-2 border-gray-300 bg-gray-100 rounded-lg outline-none"
                                       readonly>
                            </div>

                            <!-- Student Number -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-100ms">
                                <label for="edit_student_number" class="font-semibold text-gray-700">Student Number</label>
                                <input type="text" 
                                       id="edit_student_number" 
                                       name="student_number" 
                                       placeholder="Enter Student Number"
                                       x-model="student_number"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="studentErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="studentErrMsg.length > 0">
                                    <template x-for="error in studentErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Last Name -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-200ms">
                                <label for="edit_lastname" class="font-semibold text-gray-700">Last Name</label>
                                <input type="text" 
                                       id="edit_lastname" 
                                       name="lastname" 
                                       placeholder="Enter Last Name"
                                       x-model="lastname"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="lastnameErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="lastnameErrMsg.length > 0">
                                    <template x-for="error in lastnameErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- First Name -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-300ms">
                                <label for="edit_firstname" class="font-semibold text-gray-700">First Name</label>
                                <input type="text" 
                                       id="edit_firstname" 
                                       name="firstname" 
                                       placeholder="Enter First Name"
                                       x-model="firstname"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="firstnameErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="firstnameErrMsg.length > 0">
                                    <template x-for="error in firstnameErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <!-- Batch -->
                            <div class="flex flex-col gap-2 animate__animated animate__fadeInLeft animate__delay-400ms">
                                <label for="edit_batch" class="font-semibold text-gray-700">Batch</label>
                                <input type="text" 
                                       id="edit_batch" 
                                       name="batch" 
                                       placeholder="Enter Batch"
                                       x-model="batch"
                                       @keyup="validateForm()"
                                       class="pl-4 p-3 border-2 rounded-lg focus:ring-1 focus:ring-blue-400  outline-none transition-all duration-300"
                                       :class="batchErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-200' : 'border-gray-300'" 
                                       required>
                                <div class="text-red-600 text-sm animate__animated animate__fadeIn"
                                     x-show="batchErrMsg.length > 0">
                                    <template x-for="error in batchErrMsg" :key="error">
                                        <p x-text="error" class="flex items-center gap-1">
                                            <i class="fas fa-exclamation-circle"></i>
                                        </p>
                                    </template>
                                </div>
                            </div>
                            <div class="space-y-5">
                                <!-- Schedule Section -->
                                <div class="pt-4 border-t border-gray-200">
                                    <h3 class="font-bold text-lg text-gray-800 mb-4 flex items-center gap-2">
                                        <i class="fas fa-clock text-blue-600"></i>
                                        Work Schedule
                                    </h3>
                                    
                                    <!-- Time In / Time Out -->
                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                        <!-- Time In -->
                                        <div class="flex flex-col gap-2">
                                            <label for="edit_time_in" class="font-semibold text-gray-700">Time In</label>
                                            <input type="time" 
                                                id="edit_time_in" 
                                                name="time_in" 
                                                x-model="time_in"
                                                class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                        </div>
                                        
                                        <!-- Time Out -->
                                        <div class="flex flex-col gap-2">
                                            <label for="edit_time_out" class="font-semibold text-gray-700">Time Out</label>
                                            <input type="time" 
                                                id="edit_time_out" 
                                                name="time_out" 
                                                x-model="time_out"
                                                class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                        </div>
                                    </div>
                                    
                                    <!-- Lunch Break -->
                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                        <!-- Lunch Start -->
                                        <div class="flex flex-col gap-2">
                                            <label for="edit_lunch_start" class="font-semibold text-gray-700">Lunch Start</label>
                                            <input type="time" 
                                                id="edit_lunch_start" 
                                                name="lunch_start" 
                                                x-model="lunch_start"
                                                class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                        </div>
                                        
                                        <!-- Lunch End -->
                                        <div class="flex flex-col gap-2">
                                            <label for="edit_lunch_end" class="font-semibold text-gray-700">Lunch End</label>
                                            <input type="time" 
                                                id="edit_lunch_end" 
                                                name="lunch_end" 
                                                x-model="lunch_end"
                                                class="pl-4 p-3 border-2 border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-400 outline-none transition-all duration-300">
                                        </div>
                                    </div>
                                    
                                    <!-- Overtime Option -->
                                    <div class="flex items-center gap-3 mb-4">
                                        <input type="checkbox" 
                                            id="edit_allow_overtime" 
                                            name="allow_overtime" 
                                            x-model="allow_overtime"
                                            class="h-5 w-5 text-blue-600 rounded border-gray-300">
                                        <label for="edit_allow_overtime" class="font-semibold text-gray-700">Allow Overtime</label>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Right Column - Profile Picture with Crop -->
<div class="space-y-5 animate__animated animate__fadeInRight">
    <!-- Current Profile Picture -->
    <div class="flex flex-col gap-2 text-center">
        <label class="font-semibold text-gray-700">Current Profile Picture</label>
        <div class="flex justify-center">
            <div class="relative">
                <template x-if="profile_pic">
                    <img :src="profile_pic" 
                         :alt="firstname + ' ' + lastname + ' Current Profile'" 
                         class="w-32 h-32 object-cover rounded-full border-4 border-white shadow-xl"
                         id="currentProfileImage">
                </template>
                <template x-if="!profile_pic">
                    <div class="w-32 h-32 bg-gradient-to-br from-gray-200 to-gray-300 rounded-full flex items-center justify-center shadow-xl">
                        <i class="fas fa-user text-4xl text-gray-400"></i>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Profile Picture Input -->
    <div class="flex flex-col gap-2 mt-4">
        <label for="profileInputEdit" class="font-semibold text-gray-700 text-center">Update Profile Picture (Optional)</label>
        <div class="relative">
            <input type="file" 
                   id="profileInputEdit" 
                   name="profile" 
                   accept=".jpeg,.jpg,.png"
                   class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-all duration-300"
                   @change="handleImageSelectEdit($event)">
        </div>
        
        <!-- Hidden input to store cropped image data -->
        <input type="hidden" 
               id="croppedImageInputEdit" 
               name="cropped_image">
        
        <p class="text-sm text-blue-600 mt-1 flex items-center gap-1">
            <i class="fas fa-info-circle"></i>
            Leave empty to keep current picture
        </p>
        
        <!-- Action buttons for existing image -->
        <div x-show="profile_pic && !selectedImageEdit" class="flex gap-2 justify-center mt-3">
            <button type="button" 
                    @click="editExistingImage()"
                    class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2">
                <i class="fas fa-crop-alt"></i>
                <span>Edit Existing Image</span>
            </button>
            <button type="button" 
                    @click="removeExistingImage()"
                    class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2">
                <i class="fas fa-trash-alt"></i>
                <span>Remove Image</span>
            </button>
        </div>
    </div>

    <!-- Image Preview and Crop Area -->
    <div x-show="selectedImageEdit || isEditingExistingImage" class="space-y-4 animate__animated animate__fadeIn">
        <!-- Image Preview Container -->
        <div class="border-2 border-dashed border-blue-300 rounded-xl p-4 bg-blue-50">
            <div class="text-center mb-3">
                <span class="font-medium text-blue-700" x-text="isEditingExistingImage ? 'Editing Existing Profile Picture' : 'Preview & Crop Area'"></span>
                <p class="text-sm text-blue-600">Drag to adjust the crop box</p>
            </div>
            
            <!-- Image Container for Cropper -->
            <div class="flex justify-center">
                <img id="imageToCropEdit" class="max-h-64 max-w-full rounded-lg shadow-md" alt="Image to crop">
            </div>
        </div>

        <!-- Preview of Cropped Image -->
        <div x-show="croppedImageUrlEdit" 
             class="border-2 border-green-300 rounded-xl p-4 bg-green-50 animate__animated animate__fadeInUp">
            <div class="text-center mb-3">
                <span class="font-medium text-green-700">Cropped Preview</span>
                <p class="text-sm text-green-600">This is how the image will appear</p>
            </div>
            <div class="flex justify-center">
                <img :src="croppedImageUrlEdit" alt="Cropped Preview" 
                     class="w-32 h-32 object-cover rounded-full border-4 border-white shadow-xl">
            </div>
        </div>

        <!-- Crop Controls -->
        <div x-show="selectedImageEdit || isEditingExistingImage" class="flex gap-2 justify-center animate__animated animate__fadeInUp">
            <button type="button" 
                    id="cropButtonEdit"
                    @click="cropImageEdit()"
                    class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 shadow-md transition-all duration-300 transform hover:scale-105">
                <i class="fas fa-crop mr-2"></i>Crop Image
            </button>
            <button type="button" 
                    id="rotateLeftButtonEdit"
                    @click="rotateImageEdit(-90)"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-md transition-all duration-300 transform hover:scale-105">
                <i class="fas fa-rotate-left mr-2"></i>Rotate Left
            </button>
            <button type="button" 
                    id="rotateRightButtonEdit"
                    @click="rotateImageEdit(90)"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-md transition-all duration-300 transform hover:scale-105">
                <i class="fas fa-rotate-right mr-2"></i>Rotate Right
            </button>
            <button type="button" 
                    id="resetCropButtonEdit"
                    @click="resetCropEdit()"
                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 shadow-md transition-all duration-300 transform hover:scale-105">
                <i class="fas fa-redo mr-2"></i>Reset
            </button>
        </div>
    </div>

    <!-- Instruction when no image is selected -->
    <div x-show="!selectedImageEdit && !isEditingExistingImage" 
         class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center bg-gray-50">
        <i class="fas fa-image text-5xl text-gray-300 mb-4"></i>
        <p class="text-gray-600 font-medium">Select an image to update profile picture</p>
        <p class="text-sm text-gray-500 mt-2">Supported formats: JPG, PNG (Max 5MB)</p>
        <div x-show="profile_pic" class="mt-4">
            <button type="button"
                    @click="editExistingImage()"
                    class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2 mx-auto">
                <i class="fas fa-crop-alt"></i>
                <span>Edit Current Picture</span>
            </button>
        </div>
    </div>
</div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-4 mt-10 mb-6">
                        <button type="button" 
                                id="cancelEditButton"
                                class="px-8 py-3 text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-lg transition-all duration-300 transform hover:scale-105 flex items-center gap-2"
                                x-on:click="modalEdit = false; clearFormInput(); clearFormErrMsg(); resetCropEdit()">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>

                        <button type="submit"
                                id="submitEditButton"
                                class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow-lg transition-all duration-300 transform hover:scale-105 flex items-center gap-2">
                            <i class="fas fa-save"></i>
                            Update Trainee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Column Filter Modal - Clean Design -->
    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[400px] bg-white rounded-2xl shadow-2xl z-50 overflow-hidden"
        x-show="showColumnFilter"
        x-on:click.outside="showColumnFilter = false; saveColumnVisibility()"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-init="loadColumnVisibility()"
        x-cloak>

        <!-- Modal Header with Close Button (Right side) -->
        <div class="bg-gradient-to-r from-purple-600 to-purple-700 px-6 pt-6 pb-4 text-white">
            <div class="flex items-center justify-between mb-1">
                <div class="flex items-center gap-3">
                    <i class="fas fa-filter"></i>
                    <h1 class="font-bold text-xl">COLUMN FILTER</h1>
                </div>
                <button type="button"
                        @click="showColumnFilter = false; saveColumnVisibility()"
                        class="p-2 -mt-2 -mr-2 text-white hover:text-purple-200 transition-colors duration-200 rounded-full hover:bg-purple-700 focus:outline-none focus:ring-1 focus:ring-purple-300"
                        aria-label="Close">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <p class="text-purple-100 text-sm">Select which columns to display</p>
        </div>

        <!-- Modal Content -->
        <div class="p-6">
            <div class="space-y-3 max-h-64 overflow-y-auto custom-scrollbar">
                <template x-for="(column, index) in columnFilters" :key="index">
                    <!-- Skip the 'select' column -->
                    <template x-if="column.key !== 'select'">
                        <label class="flex items-center gap-3 p-3 hover:bg-gray-50 rounded-lg cursor-pointer transition-colors duration-150">
                            <input type="checkbox" 
                                x-model="columnFilters[index].visible"
                                class="h-4 w-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                            <span class="text-gray-700 font-medium" x-text="columnFilters[index].label"></span>
                        </label>
                    </template>
                </template>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-gray-200">
                <button type="button"
                        @click="resetColumnFilters()"
                        class="px-4 py-2 text-purple-600 bg-purple-100 hover:bg-purple-200 rounded-lg transition-all duration-300 flex items-center gap-2">
                    <i class="fas fa-redo"></i>
                    Reset All
                </button>
                <button type="button"
                        @click="showColumnFilter = false; saveColumnVisibility()"
                        class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2">
                    <i class="fas fa-check"></i>
                    Apply Changes
                </button>
            </div>
        </div>
    </div>
    <div class="fixed inset-0 bg-black bg-opacity-50 z-40 backdrop-blur-sm transition-opacity duration-300"
        x-show="modalAdd || modalEdit || alertMessage || showColumnFilter"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak>
    </div>

    <!-- Cropper.js JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    
    <!-- Font Awesome for icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    
    <!-- SheetJS for Excel export -->
    <script src="https://unpkg.com/xlsx/dist/xlsx.full.min.js"></script>
    
    <style>
        @keyframes progress {
            from { width: 100%; }
            to { width: 0%; }
        }
        
        .animate-delay-100ms {
            animation-delay: 100ms;
        }
        
        .animate-delay-200ms {
            animation-delay: 200ms;
        }
        
        .animate-delay-300ms {
            animation-delay: 300ms;
        }
        
        .animate-delay-400ms {
            animation-delay: 400ms;
        }
        
        .animate-delay-500ms {
            animation-delay: 500ms;
        }
        
        /* Custom scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        /* Ensure modals are on top of blurred background */
        .z-50 {
            z-index: 50 !important;
        }
        
        .z-40 {
            z-index: 40 !important;
        }
        
        .z-30 {
            z-index: 30 !important;
        }
    </style>
    
    <script>
        function createTempTable() {
            const originalTable = document.getElementById("studentTable");
            const tempTable = document.createElement("table");

            // Create table header
            const thead = document.createElement("thead");
            const originalHeadRow = originalTable.querySelector("thead tr");
            const tempHeadRow = originalHeadRow.cloneNode(false);

            // Copy only valid columns (excluding checkbox and actions)
            const headCells = Array.from(originalHeadRow.cells);
            headCells.forEach((cell, index) => {
                if (index !== 0 && cell.textContent.trim() !== "Actions") {
                    const newCell = cell.cloneNode(true);
                    tempHeadRow.appendChild(newCell);
                }
            });
            thead.appendChild(tempHeadRow);
            tempTable.appendChild(thead);

            // Create table body
            const tbody = document.createElement("tbody");
            const rows = originalTable.querySelectorAll("tbody tr");
            rows.forEach(row => {
                const tempRow = row.cloneNode(false);
                const cells = Array.from(row.cells);

                cells.forEach((cell, index) => {
                    // Exclude checkbox and actions columns
                    if (index !== 0 && index !== cells.length - 1) {
                        const newCell = document.createElement("td");

                        // Check if the cell is in the "DATE CREATED" column (index 8)
                        if (index === 8) {
                            const rawDate = cell.textContent.trim();
                            if (rawDate !== "N/A" && !isNaN(Date.parse(rawDate))) {
                                // Convert the raw date string to a Date object, then format it
                                const formattedDate = new Date(rawDate).toLocaleString('en-US', {
                                    hour12: true
                                });
                                newCell.textContent = formattedDate; // Set formatted date as text
                            } else {
                                newCell.textContent = rawDate; // Leave "N/A" or other non-date values as is
                            }
                        } else {
                            // Copy the text of other columns (e.g., Status) directly
                            newCell.textContent = cell.textContent.trim();
                        }

                        tempRow.appendChild(newCell);
                    }
                });
                tbody.appendChild(tempRow);
            });
            tempTable.appendChild(tbody);

            return tempTable;
        }

        function exportToExcel() {
            // Check if student data is available
            if (!window.studentList || window.studentList.length === 0) {
                alert("No data available to export.");
                return;
            }

            // Convert trainee data into a format suitable for Excel
            const dataForExport = window.studentList.map(trainee => ({
                "Trainee ID": trainee.trainee_id,
                "Student Number": trainee.student_number,
                "Last Name": trainee.lastname,
                "First Name": trainee.firstname,
                "Status": trainee.status || 'Evaluating',
                "Hours": trainee.set_hours || 0,
                "Batch": trainee.batch || 'N/A',
                "Date Created": new Date(trainee.created_at).toLocaleDateString('en-US')
            }));

            // Create a worksheet from JSON data
            const worksheet = XLSX.utils.json_to_sheet(dataForExport);

            // Create a new workbook and add the worksheet
            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, "Trainee List");

            // Set column widths to ensure proper formatting
            worksheet["!cols"] = [
                { wch: 15 }, // Trainee ID
                { wch: 20 }, // Student Number
                { wch: 20 }, // Last Name
                { wch: 20 }, // First Name
                { wch: 15 }, // Status
                { wch: 10 }, // Hours
                { wch: 15 }, // Batch
                { wch: 25 }  // Date Created
            ];

            // Download the Excel file
            XLSX.writeFile(workbook, "Trainee_List.xlsx");
        }
    </script>
</body>
</html>