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

date_default_timezone_set('Asia/Manila');
$server_time = date('Y-m-d\TH:i');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student</title>
    <?php include "styles/styles.php" ?>

</head>

<body x-data="{
        modalAdd: false,
        modalEdit: false,
        bodyScrollLock: false,
        serverTime: '<?php echo $server_time; ?>',
        traineeList: [],
        traineeIDList: [],
        paginatedList: [],
        filteredList: [], // Initialize filteredList
        perPage: 5,
        
        viewModal: false,
        selectedTime: null,
        late_minutes: 0,
        lunch_minutes: 60,
        overtime_minutes: 0,
        is_ontime: false,
        is_late: false,
        currentPage: 1,
        totalPages: 1,
        searchTerm: '',  // No storage, resets on page refresh/change
        trainee_id: '',
        student_number: '',
        lastname: '',
        firstname: '',
        profile:'',
        profile_pic:'',
        lastnameErrMsg:[],
        firstnameErrMsg:[],
        ojtErrMsg:[],
        studentErrMsg : [],
        errMsg: '',
        hasError: false,
        alertMessage: '',
        alertType: '',
        selectedTrainees: [], // Initialize selectedStudents
        selectAll: false,
        sortBy: '',
        sortAsc: true,
        time_in: '',
        time_out: '',
        minDateTime: '',
        time_id: '',
        startDate: '',
        endDate: '',
        filterStatus: 'On Going',
        tooltipTimeout: null,

        columnVisibility: {
            student_number: true,
            lastname: true,
            firstname: true,
            time_in: true,
            time_out: true,
            status: true,
            late: true,
            overtime: true,
            work_time: true,
            actions: true
        },

        calculateOvertimeMinutes() {
    if (!this.trainee_id || !this.time_in || !this.time_out) return 0;
    
    const schedule = this.getTraineeSchedule(this.trainee_id);
    if (!schedule || !schedule.time_out || !schedule.allow_overtime) return 0;
    
    // Parse the actual time_out datetime
    const actualDateTime = new Date(this.time_out);
    
    // Parse the expected time_out (use same date as time_out, but with schedule time)
    const expectedDateTime = new Date(this.time_out);
    const timeParts = schedule.time_out.split(':');
    expectedDateTime.setHours(
        parseInt(timeParts[0]), 
        parseInt(timeParts[1] || 0), 
        parseInt(timeParts[2] || 0)
    );
    
    // Calculate overtime in minutes
    if (actualDateTime > expectedDateTime) {
        const diffMs = actualDateTime - expectedDateTime;
        return Math.floor(diffMs / 60000);
    }
    
    return 0;
},


        init() {
    // Fetch initial data
    this.getTrainee();
    this.getTrainee_id();
    this.refreshServerTime(); // This will work now
     this.sortBy = 'time_in';
    this.sortAsc = false; // false for descending (newest first)
    
    // Get current date for initial values
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    
    // Set initial values
    this.minDateTime = `${year}-${month}-${day}T00:00`;
    this.time_in = `${year}-${month}-${day}T${hours}:${minutes}`;
    
    // Initialize column filters if needed
    if (!this.columnFilters) {
        this.columnFilters = {
            student_number: '',
            lastname: '',
            firstname: '',
            status: 'all',
            late_filter: 'all',
            overtime_filter: 'all',
            work_time_min: '',
            work_time_max: ''
        };
    }
    
    // Refresh time every minute - This will work with the simplified method
    setInterval(() => {
        this.refreshServerTime();
    }, 60000);
    
    // Refresh data every 3 seconds
    setInterval(() => {
        this.getTrainee();
    }, 3000);  
},

refreshServerTime() {
    // Use JavaScript to update the time (close enough for most purposes)
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    this.serverTime = `${year}-${month}-${day}T${hours}:${minutes}`;
},


getCurrentDateTime() {
        return this.serverTime;
    },

    columnFilters: {
    student_number: '',
    lastname: '',
    firstname: '',
    status: 'all',
    late_filter: 'all',
    overtime_filter: 'all',
    work_time_min: '',
    work_time_max: ''
},



        tableTooltip: {
            content: '',
            visible: false,
            x: 0,
            y: 0,
            position: 'top', // top, bottom, left, right
            arrowPosition: 'top' // which side the arrow appears on
        },

        showTableTooltip(event, content, options = {}) {
    // Clear any existing timeout
    if (this.tooltipTimeout) {
        clearTimeout(this.tooltipTimeout);
        this.tooltipTimeout = null;
    }
    
    // Debug: Check if content is generated
    console.log('Tooltip content:', content);
    
    if (!content || content.trim() === '') {
        console.log('No content for tooltip');
        return;
    }
    
    this.tableTooltip.content = content;
    
    // Get the table container
    const tableContainer = event.target.closest('.rounded-md');
    if (!tableContainer) {
        console.log('No table container found');
        return;
    }
    
    const containerRect = tableContainer.getBoundingClientRect();
    const elementRect = event.target.getBoundingClientRect();
    
    // Position relative to container
    const elementCenterX = elementRect.left + elementRect.width/2 - containerRect.left;
    const elementCenterY = elementRect.top + elementRect.height/2 - containerRect.top;
    
    // Estimate tooltip size
    const estimatedTooltipWidth = 280;
    const estimatedTooltipHeight = 160;
    
    // Calculate available space in all directions
    const spaceAbove = elementRect.top - containerRect.top;
    const spaceBelow = containerRect.bottom - elementRect.bottom;
    const spaceLeft = elementRect.left - containerRect.left;
    const spaceRight = containerRect.right - elementRect.right;
    
    // Determine best position
    let position, arrowPosition, tooltipX, tooltipY;
    
    // Try top first (most common)
    if (spaceAbove >= estimatedTooltipHeight + 10) {
        position = 'top';
        arrowPosition = 'top';
        tooltipX = elementCenterX;
        tooltipY = elementRect.top - containerRect.top - 10;
    }
    // Try bottom if top doesn't fit
    else if (spaceBelow >= estimatedTooltipHeight + 10) {
        position = 'bottom';
        arrowPosition = 'bottom';
        tooltipX = elementCenterX;
        tooltipY = elementRect.bottom - containerRect.top + 10;
    }
    // Try left if vertical doesn't fit
    else if (spaceLeft >= estimatedTooltipWidth + 10) {
        position = 'left';
        arrowPosition = 'left';
        tooltipX = elementRect.left - containerRect.left - 10;
        tooltipY = elementCenterY;
    }
    // Try right as last resort
    else {
        position = 'right';
        arrowPosition = 'right';
        tooltipX = elementRect.right - containerRect.left + 10;
        tooltipY = elementCenterY;
    }
    
    // Adjust horizontal position to stay within container
    tooltipX = Math.max(
        estimatedTooltipWidth/2 + 10,
        Math.min(
            containerRect.width - estimatedTooltipWidth/2 - 10,
            tooltipX
        )
    );
    
    // Adjust vertical position
    tooltipY = Math.max(
        estimatedTooltipHeight/2 + 10,
        Math.min(
            containerRect.height - estimatedTooltipHeight/2 - 10,
            tooltipY
        )
    );
    
    // Calculate transform based on position
    let transform = '';
    switch(position) {
        case 'top':
            transform = 'translate(-50%, -100%)';
            break;
        case 'bottom':
            transform = 'translate(-50%, 0)';
            break;
        case 'left':
            transform = 'translate(-100%, -50%)';
            break;
        case 'right':
            transform = 'translate(0, -50%)';
            break;
    }
    
    // Update tooltip properties
    this.tableTooltip.x = tooltipX;
    this.tableTooltip.y = tooltipY;
    this.tableTooltip.position = position;
    this.tableTooltip.arrowPosition = arrowPosition;
    this.tableTooltip.transform = transform;
    this.tableTooltip.visible = true;
    
    console.log('Tooltip shown at:', { x: tooltipX, y: tooltipY, transform });
},
formatTimeDisplay(startTime, endTime) {
    const format = (timeStr) => {
        if (!timeStr || timeStr === '00:00:00') return 'N/A';
        try {
            const parts = timeStr.split(':');
            let hours = parseInt(parts[0]);
            const minutes = parseInt(parts[1]);
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            return `${hours}:${minutes.toString().padStart(2, '0')} ${ampm}`;
        } catch (e) {
            return timeStr;
        }
    };
    
    return `${format(startTime)} - ${format(endTime)}`;
},

calculateSuggestedTimeOut() {
    if (!this.time_in) {
        this.showAlert('Please set Time In first', 'error');
        return;
    }
    
    const timeIn = new Date(this.time_in);
    
    // Add 8 hours for standard work day
    const suggestedTimeOut = new Date(timeIn.getTime() + (8 * 60 * 60 * 1000));
    
    // Format to datetime-local format
    const year = suggestedTimeOut.getFullYear();
    const month = String(suggestedTimeOut.getMonth() + 1).padStart(2, '0');
    const day = String(suggestedTimeOut.getDate()).padStart(2, '0');
    const hours = String(suggestedTimeOut.getHours()).padStart(2, '0');
    const minutes = String(suggestedTimeOut.getMinutes()).padStart(2, '0');
    
    this.time_out = `${year}-${month}-${day}T${hours}:${minutes}`;
    this.showAlert('Suggested 8-hour work day calculated', 'success');
},


        // Method to hide tooltip
        hideTableTooltip(delay = 0) {
            if (delay > 0) {
                this.tooltipTimeout = setTimeout(() => {
                    this.tableTooltip.visible = false;
                }, delay);
            } else {
                this.tableTooltip.visible = false;
            }
        },

        // Method to generate tooltip content (wrap your existing methods)
        getTooltipContent(time, type = 'status') {
            switch(type) {
                case 'status':
                    return this.generateStatusTooltipContent(time);
                case 'late':
                    return this.generateLateTooltipContent(time);
                case 'overtime':
                    return this.generateOvertimeTooltipContent(time);
                default:
                    return '';
            }
        },

        setSort(column) {
    if (this.sortBy === column) {
        // Toggle direction if clicking the same column
        this.sortAsc = !this.sortAsc;
    } else {
        // Set new column and default to appropriate direction
        this.sortBy = column;
        // For time_in, default to descending (latest first)
        // For other columns, default to ascending
        this.sortAsc = column === 'time_in' ? false : true;
    }
    
    console.log(`Sorting by ${column} ${this.sortAsc ? 'ascending' : 'descending'}`);
    
    // Apply sorting to the already filtered list
    this.applySorting();
    this.paginate();
},

        calculateScheduleStats(trainee_id, time_in, time_out) {
            // This will be calculated in the backend, but we can show preview here
            return {
                late_minutes: 0,
                overtime_minutes: 0,
                lunch_minutes: 60,
                is_ontime: true,
                is_late: false
            };
        },

        getTraineeSchedule(trainee_id) {
            // First, try to get from traineeIDList
            const trainee = this.traineeIDList.find(t => t.trainee_id === trainee_id);
            if (trainee) {
                return {
                    time_in: trainee.time_in || '07:30:00',
                    time_out: trainee.time_out || '17:00:00',
                    lunch_start: trainee.lunch_start || '12:00:00',
                    lunch_end: trainee.lunch_end || '13:00:00',
                    allow_overtime: trainee.allow_overtime == '1' || trainee.allow_overtime == 1
                };
            }
            
            // If not found in traineeIDList, return defaults
            return {
                time_in: '07:30:00',
                time_out: '17:00:00',
                lunch_start: '12:00:00',
                lunch_end: '13:00:00',
                allow_overtime: false
            };
        },

        generateStatusTooltipContent(time) {
    if (!time) return '';
    
    let content = `
        <div class='font-semibold text-blue-300 mb-2'>Time Record Details</div>
        <div class='space-y-1 text-left'>
            <div class='flex justify-between'>
                <span class='text-gray-300'>Time In:</span>
                <span class='font-medium'>${this.formatDateTime(time.time_in)}</span>
            </div>
            <div class='flex justify-between'>
                <span class='text-gray-300'>Time Out:</span>
                <span class='font-medium'>${time.time_out !== '0000-00-00 00:00:00' ? this.formatDateTime(time.time_out) : 'Not yet clocked out'}</span>
            </div>`;
    
    if (time.late_minutes > 0) {
        content += `
            <div class='flex justify-between'>
                <span class='text-gray-300'>Late by:</span>
                <span class='font-bold text-yellow-300'>${this.formatMinutes(time.late_minutes)}</span>
            </div>`;
    }
    
    if (time.overtime_minutes > 0) {
        content += `
            <div class='flex justify-between'>
                <span class='text-gray-300'>Overtime:</span>
                <span class='font-bold text-purple-300'>${this.formatMinutes(time.overtime_minutes)}</span>
            </div>`;
    }
    
    content += `
            <div class='flex justify-between border-t border-gray-700 pt-1 mt-1'>
                <span class='text-gray-300'>Work Hours:</span>
                <span class='font-bold text-green-300'>${this.formatHours(time.hours)}</span>
            </div>
        </div>
    `;
    
    return content;
},

// Method to generate late tooltip content
generateLateTooltipContent(time) {
    const schedule = this.getTraineeSchedule(time.trainee_id);
    const allowOvertime = schedule?.allow_overtime ? 'Overtime is permitted for this trainee' : 'Overtime not typically permitted';
    
    return `
        <div class='font-semibold text-yellow-300 mb-2 flex items-center gap-1'>
            <i class='fas fa-exclamation-triangle'></i>
            Late Attendance
        </div>
        <div class='space-y-2 text-left'>
            <div class='flex justify-between items-center'>
                <span class='text-gray-300'>Expected:</span>
                <span class='font-medium text-green-300'>${this.getExpectedTimeIn(time)}</span>
            </div>
            <div class='flex justify-between items-center'>
                <span class='text-gray-300'>Actual:</span>
                <span class='font-medium text-red-300'>${this.formatTimeFromDateTime(time.time_in)}</span>
            </div>
            <div class='flex justify-between items-center pt-2 border-t border-gray-700'>
                <span class='text-gray-300'>Late Duration:</span>
                <span class='font-bold text-yellow-300 text-sm'>${this.formatMinutes(time.late_minutes)}</span>
            </div>
            <div class='text-xs text-gray-400 pt-1'>
                <i class='fas fa-info-circle mr-1'></i>
                Based on trainee's schedule
            </div>
        </div>
    `;
},

// Method to generate overtime tooltip content
generateOvertimeTooltipContent(time) {
    const schedule = this.getTraineeSchedule(time.trainee_id);
    const overtimeNote = schedule?.allow_overtime ? 
        `<div class='text-xs text-green-400 pt-1'>
            <i class='fas fa-check-circle mr-1'></i>
            Overtime is permitted for this trainee
        </div>` : 
        `<div class='text-xs text-yellow-400 pt-1'>
            <i class='fas fa-exclamation-triangle mr-1'></i>
            Overtime not typically permitted
        </div>`;
    
    return `
        <div class='font-semibold text-purple-300 mb-2 flex items-center gap-1'>
            <i class='fas fa-bolt'></i>
            Overtime Work
        </div>
        <div class='space-y-2 text-left'>
            <div class='flex justify-between items-center'>
                <span class='text-gray-300'>Scheduled End:</span>
                <span class='font-medium text-green-300'>${this.getExpectedTimeOut(time)}</span>
            </div>
            <div class='flex justify-between items-center'>
                <span class='text-gray-300'>Actual End:</span>
                <span class='font-medium text-blue-300'>${this.formatTimeFromDateTime(time.time_out)}</span>
            </div>
            <div class='flex justify-between items-center pt-2 border-t border-gray-700'>
                <span class='text-gray-300'>Overtime:</span>
                <span class='font-bold text-purple-300 text-sm'>${this.formatMinutes(time.overtime_minutes)}</span>
            </div>
            ${overtimeNote}
        </div>
    `;
},

        viewTimeDetails(time) {
            this.selectedTime = time;
            this.viewModal = true;
            this.bodyScrollLock = true;
            
            // Disable body scroll
            document.body.style.overflow = 'hidden';
            document.body.style.position = 'fixed';
            document.body.style.height = '100%';
            document.body.style.width = '100%';
        },
        closeViewModal() {
            this.viewModal = false;
            this.bodyScrollLock = false;
            
            // Check if any other modal is open before resetting scroll
            if (!this.modalAdd && !this.modalEdit && !this.viewModal) {
                document.body.style.overflow = '';
                document.body.style.position = '';
                document.body.style.height = '';
                document.body.style.width = '';
            }
        },

willTooltipFit(element, position) {
    if (!element || !this.tooltip) return false;
    
    const rect = element.getBoundingClientRect();
    const tooltipRect = this.tooltip.getBoundingClientRect();
    
    switch(position) {
        case 'top':
            return rect.top - tooltipRect.height - 20 > 0;
        case 'bottom':
            return window.innerHeight - rect.bottom - tooltipRect.height - 20 > 0;
        case 'left':
            return rect.left - tooltipRect.width - 20 > 0;
        case 'right':
            return window.innerWidth - rect.right - tooltipRect.width - 20 > 0;
        default:
            return false;
    }
},

getTimeDetails(time) {
    if (!time) return {};
    
    const details = {
        trainee: `${time.firstname} ${time.lastname} (${time.student_number})`,
        date: this.formatDateTime(time.time_in).split(' at ')[0],
        time_in: this.formatDateTime(time.time_in),
        time_out: time.time_out !== '0000-00-00 00:00:00' ? this.formatDateTime(time.time_out) : 'Not yet clocked out',
        work_hours: this.formatHours(time.hours),
        late_minutes: time.late_minutes > 0 ? this.formatMinutes(time.late_minutes) : 'None',
        overtime_minutes: time.overtime_minutes > 0 ? this.formatMinutes(time.overtime_minutes) : 'None',
        lunch_minutes: this.formatMinutes(time.lunch_minutes),
        is_ontime: time.is_ontime == '1' ? 'Yes' : 'No',
        is_late: time.is_late == '1' ? 'Yes' : 'No',
        status: this.getTimeStatus(time),
        expected_time_in: this.getExpectedTimeIn(time),
        expected_time_out: this.getExpectedTimeOut(time)
    };
    
    return details;
},
        
        // Format minutes to readable time
        formatMinutes(minutes) {
            if (!minutes || minutes === 0) return '0m';
            
            const hours = Math.floor(minutes / 60);
            const mins = minutes % 60;
            
            if (hours > 0) {
                return `${hours}h ${mins}m`;
            }
            return `${mins}m`;
        },
        
        // Get status badge class
        getTimeStatusClass(status) {
            switch(status) {
                case 'On Time': return 'bg-green-100 text-green-800 border-green-200';
                case 'Late': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
                case 'Overtime': return 'bg-purple-100 text-purple-800 border-purple-200';
                default: return 'bg-gray-100 text-gray-800 border-gray-200';
            }
        },

        getTimeStatus(time) {
            if (!time) return 'Recorded';
            
            // Check if late (based on stored late_minutes)
            if (time.is_late == '1' && parseInt(time.late_minutes) > 0) {
                return 'Late';
            }
            
            // Check if has overtime
            if (parseInt(time.overtime_minutes) > 0) {
                return 'Overtime';
            }
            
            // Check if on time
            if (time.is_ontime == '1' || (!time.late_minutes || time.late_minutes == 0)) {
                return 'On Time';
            }
            
            return 'Recorded';
        },

        updateSchedulePreview() {
            if (!this.trainee_id || !this.time_in) return;
            
            // This will be calculated in the backend, but we can show basic info here
            const schedule = this.getTraineeSchedule(this.trainee_id);
            if (!schedule) return;
            
            // Show basic preview
            console.log('Schedule Preview:', {
                expected: schedule.time_in,
                actual: this.time_in,
                allow_overtime: schedule.allow_overtime
            });
        },

        calculateLateMinutes() {
            if (!this.trainee_id || !this.time_in) return 0;
            
            const schedule = this.getTraineeSchedule(this.trainee_id);
            if (!schedule || !schedule.time_in) return 0;
            
            // Parse the actual time_in datetime
            const actualDateTime = new Date(this.time_in);
            
            // Parse the expected time_in (use same date as actual, but with schedule time)
            const expectedDateTime = new Date(this.time_in);
            const timeParts = schedule.time_in.split(':');
            expectedDateTime.setHours(
                parseInt(timeParts[0]), 
                parseInt(timeParts[1] || 0), 
                parseInt(timeParts[2] || 0)
            );
            
            // Calculate difference in minutes
            if (actualDateTime > expectedDateTime) {
                const diffMs = actualDateTime - expectedDateTime;
                return Math.floor(diffMs / 60000); // Convert to minutes
            }
            
            return 0;
        },

        timeToMinutesFromDateTime(datetime) {
            if (!datetime) return 0;
            const timePart = datetime.split('T')[1];
            if (!timePart) return 0;
            return this.timeToMinutes(timePart);
        },

        formatTime(timeStr) {
            if (!timeStr || timeStr === '00:00:00') return 'N/A';
            
            try {
                const parts = timeStr.split(':');
                if (parts.length < 2) return timeStr;
                
                let hours = parseInt(parts[0]);
                const minutes = parseInt(parts[1]);
                
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12 || 12;
                
                return `${hours}:${minutes.toString().padStart(2, '0')} ${ampm}`;
            } catch (e) {
                return timeStr;
            }
        },

        formatTimeFromDateTime(datetime) {
            if (!datetime || datetime === '0000-00-00 00:00:00') return 'N/A';
            
            try {
                const timePart = datetime.split(' ')[1];
                if (!timePart) return 'N/A';
                return this.formatTime(timePart);
            } catch (e) {
                return 'N/A';
            }
        },

        getExpectedTimeIn(time) {
            if (!time || !time.trainee_id) return '8:00 AM';
            
            // If the time record already has schedule data from the join, use it
            if (time.schedule_time_in) {
                return this.formatTime(time.schedule_time_in);
            }
            
            // Otherwise get from traineeIDList
            const schedule = this.getTraineeSchedule(time.trainee_id);
            return schedule && schedule.time_in ? this.formatTime(schedule.time_in) : '8:00 AM';
        },

        getExpectedTimeOut(time) {
            if (!time || !time.trainee_id) return '5:00 PM';
            
            // If the time record already has schedule data from the join, use it
            if (time.schedule_time_out) {
                return this.formatTime(time.schedule_time_out);
            }
            
            // Otherwise get from traineeIDList
            const schedule = this.getTraineeSchedule(time.trainee_id);
            return schedule && schedule.time_out ? this.formatTime(schedule.time_out) : '5:00 PM';
        },


        showAlert(message, type = 'success') {
            this.alertMessage = message;
            this.alertType = type;
            setTimeout(() => this.alertMessage = '', 3000); // Hide alert after 3 seconds
        },

        submitTimeForm(event) {
            event.preventDefault();
            this.validateForm();

            if (this.hasError) {
                console.log('Form has errors, submission stopped!');
                return;
            }

            console.log('Trainee ID:', this.trainee_id);
            console.log('Student Number:', this.time_in);
            console.log('Last Name:', this.time_out);


            const formData = new FormData(event.target);

            fetch('databases/add-time.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                this.alertMessage = data.message;
                this.alertType = data.status;

                if (data.status === 'success') {
                    this.modalAdd = false;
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
            console.log('time ID:', this.time_id);
            console.log('Student Number:', this.time_in);
            console.log('Last Name:', this.time_out);

            const formData = new FormData(event.target);

            fetch('databases/edit-time.php', {
                method: 'POST',
                body: formData,
            })
            .then(response => response.json())
            .then(data => {
                console.log('Server Response:', data);  // Log server response

                this.alertMessage = data.message;
                this.alertType = data.status;

                if (data.status === 'success') {
                    this.modalEdit = false;
                    this.clearFormInput();
                    this.clearFormErrMsg();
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
        },

        deleteTime(time) {
            if (!confirm(`Are you sure you want to delete ${time.firstname} ${time.lastname}?`)) {
                return;
            }

            fetch('databases/delete-time.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ time_id: time.time_id }), // ✅ Fixed here
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    this.traineeList = this.traineeList.filter(t => t.time_id !== time.time_id);
                    this.applyFilters();
                    this.alertMessage = 'Time deleted successfully!';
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

        getTrainee() {
            fetch('get-table-data.php?get_data=time')
                .then(response => response.json())
                .then(data => {
                    // Store the current page before applying filters
                    const currentPageBeforeRefresh = this.currentPage;
                    
                    this.traineeList = data;
                    console.log('Time List:', this.traineeList);
                    
                    // Apply default sorting to time_in descending
                    if (this.sortBy === 'time_in' && !this.sortAsc) {
                        this.traineeList.sort((a, b) => {
                            const aDate = new Date(a.time_in).getTime();
                            const bDate = new Date(b.time_in).getTime();
                            return bDate - aDate; // Descending (newest first)
                        });
                    }
                    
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
                    window.traineeList = this.traineeList;
                })
                .catch(error => console.error('Error fetching time records:', error));
        },

        getTrainee_id() {
            fetch('get-table-data.php?get_data=trainee_selection')
                .then(response => response.json())
                .then(data => {                   
                    this.traineeIDList = data;
                    console.log('patient List:', this.traineeIDList);
                })
                .catch(error => console.error('Error fetching trainee:', error));
        },

        // Clear all filters
clearAllFilters() {
    this.searchTerm = '';
    this.startDate = '';
    this.endDate = '';
    this.columnFilters = {
        student_number: '',
        lastname: '',
        firstname: '',
        status: 'all',
        late_filter: 'all',
        overtime_filter: 'all',
        work_time_min: '',
        work_time_max: ''
    };
    this.applyFilters();
},

// Clear specific column filter


        applyFilters(resetPage = true) {
    // Start with the full list
    let filteredList = [...this.traineeList];

    console.log('Starting filter with', filteredList.length, 'items');

    // 1. Archive/Active filter (should be first to reduce items quickly)
    if (this.filterStatus === 'On Going') {
        filteredList = filteredList.filter(time => time.is_hidden === '0');
        console.log('After active filter:', filteredList.length);
    } else if (this.filterStatus === 'Archive') {
        filteredList = filteredList.filter(time => time.is_hidden === '1');
        console.log('After archive filter:', filteredList.length);
    }

    // 2. Date range filter
    if (this.startDate || this.endDate) {
        const start = this.startDate ? new Date(this.startDate) : null;
        const end = this.endDate ? new Date(this.endDate) : null;

        if (start) start.setHours(0, 0, 0, 0);
        if (end) end.setHours(23, 59, 59, 999);

        filteredList = filteredList.filter(time => {
            if (!time.time_in) return false;
            
            try {
                const timeInDate = new Date(time.time_in);
                if (isNaN(timeInDate.getTime())) return false;

                let matches = true;
                if (start) matches = matches && timeInDate >= start;
                if (end) matches = matches && timeInDate <= end;
                return matches;
            } catch (e) {
                console.error('Error parsing date:', time.time_in, e);
                return false;
            }
        });
        console.log('After date filter:', filteredList.length);
    }

    // 3. Global search term filter
    if (this.searchTerm.trim()) {
        const term = this.searchTerm.toLowerCase().trim();
        filteredList = filteredList.filter(time => {
            // Check all searchable fields
            const searchFields = [
                time.student_number?.toString().toLowerCase() || '',
                time.firstname?.toLowerCase() || '',
                time.lastname?.toLowerCase() || '',
                this.getTimeStatus(time).toLowerCase()
            ];
            
            return searchFields.some(field => field.includes(term));
        });
        console.log('After search filter:', filteredList.length);
    }

    // 4. Column-specific filters - apply ALL that are set
    // Student Number filter
    if (this.columnFilters?.student_number?.trim()) {
        const term = this.columnFilters.student_number.toLowerCase().trim();
        filteredList = filteredList.filter(time => 
            time.student_number?.toString().toLowerCase().includes(term)
        );
        console.log('After student number filter:', filteredList.length);
    }

    // Last Name filter
    if (this.columnFilters?.lastname?.trim()) {
        const term = this.columnFilters.lastname.toLowerCase().trim();
        filteredList = filteredList.filter(time => 
            time.lastname?.toLowerCase().includes(term)
        );
        console.log('After lastname filter:', filteredList.length);
    }

    // First Name filter
    if (this.columnFilters?.firstname?.trim()) {
        const term = this.columnFilters.firstname.toLowerCase().trim();
        filteredList = filteredList.filter(time => 
            time.firstname?.toLowerCase().includes(term)
        );
        console.log('After firstname filter:', filteredList.length);
    }

    // Status filter
    if (this.columnFilters?.status && this.columnFilters.status !== 'all') {
        filteredList = filteredList.filter(time => {
            const status = this.getTimeStatus(time);
            return status === this.columnFilters.status;
        });
        console.log('After status filter:', filteredList.length);
    }

    // Late minutes filter
    if (this.columnFilters?.late_filter && this.columnFilters.late_filter !== 'all') {
        if (this.columnFilters.late_filter === 'has_late') {
            filteredList = filteredList.filter(time => (time.late_minutes || 0) > 0);
        } else if (this.columnFilters.late_filter === 'no_late') {
            filteredList = filteredList.filter(time => !time.late_minutes || time.late_minutes <= 0);
        }
        console.log('After late filter:', filteredList.length);
    }

    // Overtime filter
    if (this.columnFilters?.overtime_filter && this.columnFilters.overtime_filter !== 'all') {
        if (this.columnFilters.overtime_filter === 'has_overtime') {
            filteredList = filteredList.filter(time => (time.overtime_minutes || 0) > 0);
        } else if (this.columnFilters.overtime_filter === 'no_overtime') {
            filteredList = filteredList.filter(time => !time.overtime_minutes || time.overtime_minutes <= 0);
        }
        console.log('After overtime filter:', filteredList.length);
    }

    // Work time range filter
    if (this.columnFilters?.work_time_min || this.columnFilters?.work_time_max) {
        const min = this.columnFilters.work_time_min ? 
                   parseFloat(this.columnFilters.work_time_min) || 0 : 0;
        const max = this.columnFilters.work_time_max ? 
                   parseFloat(this.columnFilters.work_time_max) || Infinity : Infinity;
        
        filteredList = filteredList.filter(time => {
            const hours = parseFloat(time.hours) || 0;
            return hours >= min && hours <= max;
        });
        console.log('After work time filter:', filteredList.length);
    }

    // Store filtered list before sorting
    this.filteredList = filteredList;
    
    // Apply sorting separately
    this.applySorting();
    
    window.filteredList = this.filteredList;
    this.totalPages = Math.ceil(this.filteredList.length / this.perPage) || 1;

    if (resetPage) {
        this.currentPage = 1;
    }

    console.log('Final filtered list:', this.filteredList.length, 'items');
    console.log('Total pages:', this.totalPages);
    
    this.paginate();
},

// Separate sorting method
applySorting() {
    if (!this.sortBy || this.filteredList.length === 0) return;

    this.filteredList.sort((a, b) => {
        let aValue, bValue;

        // Handle different sort types
        switch(this.sortBy) {
            case 'student_number':
                aValue = a.student_number?.toString() || '';
                bValue = b.student_number?.toString() || '';
                // For numeric comparison if possible
                const aNum = parseInt(aValue) || 0;
                const bNum = parseInt(bValue) || 0;
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    aValue = aNum;
                    bValue = bNum;
                }
                break;
                
            case 'lastname':
                aValue = (a.lastname || '').toLowerCase();
                bValue = (b.lastname || '').toLowerCase();
                break;
                
            case 'firstname':
                aValue = (a.firstname || '').toLowerCase();
                bValue = (b.firstname || '').toLowerCase();
                break;
                
            case 'hours':
                aValue = parseFloat(a.hours) || 0;
                bValue = parseFloat(b.hours) || 0;
                break;
                
            case 'late_minutes':
                aValue = parseFloat(a.late_minutes) || 0;
                bValue = parseFloat(b.late_minutes) || 0;
                break;
                
            case 'overtime_minutes':
                aValue = parseFloat(a.overtime_minutes) || 0;
                bValue = parseFloat(b.overtime_minutes) || 0;
                break;
                
            case 'time_in':
                // Handle time_in sorting with proper date parsing
                aValue = a.time_in ? new Date(a.time_in).getTime() : 0;
                bValue = b.time_in ? new Date(b.time_in).getTime() : 0;
                // If dates are invalid, treat them as 0 (oldest)
                if (isNaN(aValue)) aValue = 0;
                if (isNaN(bValue)) bValue = 0;
                break;
                
            case 'time_out':
                // Handle time_out similarly - treat '0000-00-00 00:00:00' as empty
                const aTimeOut = a.time_out && a.time_out !== '0000-00-00 00:00:00' ? a.time_out : null;
                const bTimeOut = b.time_out && b.time_out !== '0000-00-00 00:00:00' ? b.time_out : null;
                
                aValue = aTimeOut ? new Date(aTimeOut).getTime() : 0;
                bValue = bTimeOut ? new Date(bTimeOut).getTime() : 0;
                
                if (isNaN(aValue)) aValue = 0;
                if (isNaN(bValue)) bValue = 0;
                break;
                
            case 'status':
                // Sort by status text
                aValue = this.getTimeStatus(a);
                bValue = this.getTimeStatus(b);
                break;
                
            default:
                aValue = a[this.sortBy] || '';
                bValue = b[this.sortBy] || '';
        }

        // Handle null/undefined values
        if (aValue === null || aValue === undefined) aValue = '';
        if (bValue === null || bValue === undefined) bValue = '';

        // Perform comparison
        if (this.sortAsc) {
            return aValue > bValue ? 1 : (aValue < bValue ? -1 : 0);
        } else {
            return aValue < bValue ? 1 : (aValue > bValue ? -1 : 0);
        }
    });
    
    console.log(`Sorted by ${this.sortBy} ${this.sortAsc ? 'ascending' : 'descending'}`);
    console.log('First record time_in:', this.filteredList[0]?.time_in);
    console.log('Last record time_in:', this.filteredList[this.filteredList.length - 1]?.time_in);
},


        paginate() {
            this.perPage = Number(this.perPage) || 5;
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            
            // Use filteredList if available, otherwise use traineeList
            const listToPaginate = this.filteredList.length > 0 ? this.filteredList : this.traineeList;
            
            console.log('Paginating:', {
                currentPage: this.currentPage,
                perPage: this.perPage,
                start: start,
                end: end,
                totalItems: listToPaginate.length,
                filteredListLength: this.filteredList.length,
                traineeListLength: this.traineeList.length
            });
            
            this.paginatedList = listToPaginate.slice(start, end);
        },

        changePage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                console.log('Changing to Page:', page);
                this.paginate();
            }
        },

        getPaginationRange() {
            if (this.totalPages <= 1) return [1];
            
            let range = [];
            let start = Math.max(1, this.currentPage - 2);
            let end = Math.min(this.totalPages, this.currentPage + 2);
            
            // Always show first page
            if (start > 1) {
                range.push(1);
                if (start > 2) range.push('...');
            }
            
            // Middle pages
            for (let i = start; i <= end; i++) {
                range.push(i);
            }
            
            // Always show last page
            if (end < this.totalPages) {
                if (end < this.totalPages - 1) range.push('...');
                range.push(this.totalPages);
            }
            
            return range;
        },

        formatDateTime(dateString) {
            // Return N/A for empty or invalid dates
            if (!dateString || dateString === '0000-00-00 00:00:00' || isNaN(new Date(dateString))) {
                return 'N/A';
            }
            
            const date = new Date(dateString);
            
            // Return N/A if the date is still invalid
            if (isNaN(date.getTime())) {
                return 'N/A';
            }
            
            // Format options for the date part
            const datePart = date.toLocaleDateString('en-US', {
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric'
            });
            
            // Format options for the time part
            const timePart = date.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
            
            return `${datePart} at ${timePart}`;
        },

        

        formatHours(decimalHours) {
            // Return N/A for null/undefined or invalid numbers
            if (decimalHours === null || decimalHours === undefined || isNaN(decimalHours)) {
                return 'N/A';
            }
            
            const hours = Math.floor(decimalHours);
            const minutes = Math.round((decimalHours - hours) * 60);
            
            // Handle cases where rounding might give 60 minutes
            if (minutes === 60) {
                return `${hours + 1} Hour${hours + 1 !== 1 ? 's' : ''}`;
            }
            
            let result = '';
            
            if (hours > 0) {
                result += `${hours} Hour${hours !== 1 ? 's' : ''}`;
            }
            
            if (minutes > 0) {
                if (hours > 0) {
                    result += ' and ';
                }
                result += `${minutes} Minute${minutes !== 1 ? 's' : ''}`;
            }
            
            // Handle cases like 0.00 hours
            if (hours === 0 && minutes === 0) {
                return '0 Hours';
            }
            
            return result || 'N/A';  // Fallback to N/A if empty
        },

        clearFormErrMsg() {
            this.hasError = false;
            this.lastnameErrMsg = [];
            this.firstnameErrMsg = [];
            this.ojtErrMsg = [];
            this.studentErrMsg = [];
        },

        clearFormInput() {
    this.time_out = ''; 
    this.time_in = this.getCurrentDateTime(); // Set to current time
    this.trainee_id = '';
    this.late_minutes = 0;
    this.overtime_minutes = 0;
    this.lunch_minutes = 60;
    this.is_ontime = false;
    this.is_late = false;
},
        editTime(time) {
            this.modalEdit = true;
            this.time_id = time.time_id;
            this.trainee_id = time.trainee_id;
            this.time_in = time.time_in;
            this.time_out = time.time_out;
            this.late_minutes = time.late_minutes || 0;
            this.overtime_minutes = time.overtime_minutes || 0;
            this.lunch_minutes = time.lunch_minutes || 60;
            this.is_ontime = time.is_ontime == '1';
            this.is_late = time.is_late == '1';
        },

        toggleAll() {
            if (this.selectAll) {
                // Use the already filtered list from applyFilters()
                let filteredTraineeIds = this.filteredList.map(time => time.time_id);
                
                // Merge selected time, avoiding duplicates
                this.selectedTrainees = [...new Set([...this.selectedTrainees, ...filteredTraineeIds])];
            } else {
                // Deselect only filtered trainee, keep selections from other pages
                let filteredTraineeIds = this.filteredList.map(time => time.time_id);
                
                this.selectedTrainees = this.selectedTrainees.filter(id => !filteredTraineeIds.includes(id));
            }
        },

        toggleSelection(time_id) {
            if (this.selectedTrainees.includes(time_id)) {
                this.selectedTrainees = this.selectedTrainees.filter(id => id !== time_id);
            } else {
                this.selectedTrainees.push(time_id);
            }
        },

        deleteSelectedTime() {
            if (this.selectedTrainees.length === 0) {
                console.warn('No Time selected for deletion.');
                return;
            }

            console.log('Sending time_id:', JSON.stringify(this.selectedTrainees));

            if (!confirm(`Are you sure you want to delete ${this.selectedTrainees.length} trainee(s)?`)) return;

            fetch('databases/delete-selected-time.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `time_id=${encodeURIComponent(JSON.stringify(this.selectedTrainees))}`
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
                    this.traineeList = this.traineeList.filter(t => !this.selectedTrainees.includes(t.time_id));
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
        formatDateTimeNoSeconds(datetime) {
        if (!datetime) return '';
        const date = new Date(datetime);
        const pad = n => n.toString().padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
        },
        confirmImport() {
    if (confirm('Are you sure you want to upload this file?')) {
        const formData = new FormData(document.getElementById('importForm'));
        fetch('databases/import-time.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert(result.message);
                if (result.errors && result.errors.length > 0) {
                    result.errors.forEach((error, index) => {
                        setTimeout(() => {
                            alert(`Error ${index + 1} of ${result.errors.length}:\n${error}`);
                        }, index * 500);
                    });
                    setTimeout(() => {
                        window.location.reload();
                    }, result.errors.length * 500 + 500);
                } else {
                    window.location.reload();
                }
            } else {
                alert(result.message);
                if (result.errors && result.errors.length > 0) {
                    result.errors.forEach((error, index) => {
                        setTimeout(() => {
                            alert(`Error ${index + 1}:\n${error}`);
                        }, index * 500);
                    });
                }
            }

            document.getElementById('import_file').value = '';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred during the file upload.');
            document.getElementById('import_file').value = '';
        });
    } else {
        alert('File upload canceled.');
    }
},

    showTooltip(element, content, options = {}) {
        if (window.GlobalTooltip) {
            // For table cells, prefer bottom positioning for better visibility
            const isTableCell = element.closest('td') || element.closest('th');
            const defaultPosition = isTableCell ? 'bottom' : 'top';
            
            const enhancedOptions = {
                position: defaultPosition,
                bgColor: 'bg-gray-900',
                textColor: 'text-white',
                arrowColor: 'border-gray-900',
                maxWidth: '280px',
                ...options
            };
            
            window.GlobalTooltip.show(element, content, enhancedOptions);
        }
    },

    
    hideTooltip(delay = 0) {
        if (window.GlobalTooltip) {
            window.GlobalTooltip.hide(delay);
        }
    },
    setupTooltip(element, content, options = {}) {
    if (!element || !window.GlobalTooltip) return;
    
    const show = (e) => {
        e.stopPropagation();
        // Find the table container for this element
        let container = null;
        let current = element;
        while (current && current !== document.body) {
            if (current.classList && current.classList.contains('rounded-md')) {
                container = current;
                break;
            }
            current = current.parentElement;
        }
        
        window.GlobalTooltip.show(element, content, { 
            position: 'top',
            autoAdjust: true,
            maxWidth: '280px', // Slightly smaller for table
            container: container, // Pass the container
            ...options 
        });
    };
    
    const hide = () => {
        window.GlobalTooltip.hide(100);
    };
    
    element.addEventListener('mouseenter', show);
    element.addEventListener('mouseleave', hide);
    
    // Return cleanup function
    return () => {
        element.removeEventListener('mouseenter', show);
        element.removeEventListener('mouseleave', hide);
    };
},
    
    // Simple tooltip binding for elements
    bindTooltip(el, binding) {
        const { expression, modifiers } = binding;
        const content = this.evaluateTooltipContent(expression);
        const position = modifiers.includes('bottom') ? 'bottom' : 'top';
        
        this.setupTooltip(el, content, { position });
    },
    
    evaluateTooltipContent(expression) {
        // Evaluate expression in the context of your component
        try {
            return eval(`with(this) { return ${expression} }`);
        } catch (e) {
            return expression;
        }
    },
    





    }" x-init="getTrainee(); getTrainee_id();" x-cloak>

    <div>
        <div class="flex h-screen w-full" x-data="{ open: true }" x-bind:class="modalAdd || modalEdit || viewModal || alertMessage ? 'blur-sm' : ''">
            <!-- sidebar-->
            <?php include 'templates/sidebar.php'; ?>

            <!-- Content -->
            <div class="w-full duration-500" x-bind:class="open ? 'ml-64' : 'ml-24'" x-cloak>
                <!-- Header -->
                <?php include 'templates/header.php'; ?>
                <div class="px-10 w-full mt-10">
                    <div class="flex flex-col">
                        <div class="flex items-center justify-end">
                            <div class="flex gap-2 items-center w-2/3 ">
                                <span class="text-lg font-semibold">TIME IN TIME OUT</span>
                                <div class="flex items-center gap-4 shadow-tableShadow py-2  w-2/3 justify-center">
                                    
                                        <div>
                                            <label for="startDate" class="mr-2">From:</label>
                                            <input type="date" id="startDate" x-model="startDate" @change="applyFilters()"
                                                class="border p-1 rounded">
                                        </div>
                                        <div>
                                            <label for="endDate" class="mr-2">To:</label>
                                            <input type="date" id="endDate" x-model="endDate" @change="applyFilters()"
                                                class="border p-1 rounded">
                                        </div>
                                    
                                </div>
                            </div>

                            <button class="flex items-center justify-center gap-3 bg-ccssGreen text-white w-28 py-2 ml-auto"
                                x-on:click="modalAdd = true, clearFormInput()">
                                <i class="fa-solid fa-plus"></i>
                                <span>HOURS</span>
                            </button>
                        </div>

                        <div class="rounded-md p-4 pb-5 overflow-x-scroll md:overflow-x-hidden shadow-tableShadow mt-5 relative overflow-visible"
     @mouseleave="hideTableTooltip(100)">
                            <!-- Search -->
                            <div class="flex items-center justify-between gap-4 mb-4">
                                <div class="flex items-center gap-4">
                                    <div class="relative flex items-center">
                                        <input type="text" class="border shadow-lg p-1 rounded-full pl-8 border focus:border-dashColor outline-none" id="search" x-model="searchTerm" @input="applyFilters" placeholder="Search...">
                                        <i class="fa-solid fa-magnifying-glass absolute top-1/2 -translate-y-1/2 left-2 text-slate-400 text-sm"></i>
                                    </div>

                                    <div class = "md:text-xs flex">
                                        <label for="perPage">Show:</label>
                                        <select x-model="perPage" @change="applyFilters()">
                                            <option value="5">5</option>
                                            <option value="10">10</option>
                                            <option value="20">20</option>
                                        </select>
                                    </div>

                                    <div class = "md:text-xs flex">
                                        <label for="perPage">Filter:</label>
                                        <select x-model="filterStatus" @change="applyFilters()">
                                            <option value="All">All</option>
                                            <option value="On Going">On Going</option>
                                            <option value="Archive">Archive</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class = "flex gap-2">
                                <div class="relative">
                                        <form class = "flex gap-2 items-center"id="importForm" action="../databases/import-student.php" method="POST" enctype="multipart/form-data" x-on:submit.prevent="confirmImport">
                                            <input type="file" name="import_file" id="import_file" class="w-60 border border-1 border-black" required>
                                            <button type="submit" class="w-28 py-2 bg-ccssGreen hover:bg-ccssGreen duration-500 text-white font-semibold text-sm py-2 px-4 shadow-lg rounded">
                                                <i class="fa-solid fa-file-import"></i>
                                                <span>Import</span>
                                            </button>
                                        </form>
                                    </div>

                                <div class="relative">
                                    <button class="flex gap-2 items-center justify-center w-28 py-2 bg-ccssGreen hover:bg-ccssGreen duration-500 text-white font-semibold text-sm py-2 px-4 shadow-lg rounded" onclick="exportToExcel()">
                                        <i class="fa-solid fa-cloud-arrow-down"></i>
                                        <span>Export</span>
                                    </button>
                                </div>
                                </div>
                                
                            </div>

                            <!-- trainee Table -->
<table class="w-full" id="traineeTable">
    <thead class="text-black text-xs border-b border-gray-300">
        <!-- Header Row -->
        <tr>
            <th class="p-2 text-center">
                <input type="checkbox" x-model="selectAll" @change="toggleAll()"
                    :checked="paginatedList.length > 0 && paginatedList.every(t => selectedTrainees.includes(t.time_id))">
            </th>
            
            <!-- STUDENT ID with sort only -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('student_number')">
                    <span>STUDENT ID</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'student_number' || (sortBy === 'student_number' && sortAsc), 
                            'fa-arrow-up': sortBy === 'student_number' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- LAST NAME with sort only -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('lastname')">
                    <span>LAST NAME</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'lastname' || (sortBy === 'lastname' && sortAsc), 
                            'fa-arrow-up': sortBy === 'lastname' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- FIRST NAME with sort only -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('firstname')">
                    <span>FIRST NAME</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'firstname' || (sortBy === 'firstname' && sortAsc), 
                            'fa-arrow-up': sortBy === 'firstname' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- TIME IN with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('time_in')">
                    <span>TIME IN</span>
                    <i class="fa-solid ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down opacity-100': sortBy === 'time_in' && !sortAsc, 
                            'fa-arrow-up opacity-100': sortBy === 'time_in' && sortAsc,
                            'fa-arrow-down opacity-0 group-hover:opacity-100': sortBy !== 'time_in'
                        }"></i>
                </div>
            </th>
            
            <!-- TIME OUT with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('time_out')">
                    <span>TIME OUT</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'time_out' || (sortBy === 'time_out' && sortAsc), 
                            'fa-arrow-up': sortBy === 'time_out' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- STATUS with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('status')">
                    <span>STATUS</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'status' || (sortBy === 'status' && sortAsc), 
                            'fa-arrow-up': sortBy === 'status' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- LATE with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('late_minutes')">
                    <span>LATE</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'late_minutes' || (sortBy === 'late_minutes' && sortAsc), 
                            'fa-arrow-up': sortBy === 'late_minutes' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- OVERTIME with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('overtime_minutes')">
                    <span>OVERTIME</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'overtime_minutes' || (sortBy === 'overtime_minutes' && sortAsc), 
                            'fa-arrow-up': sortBy === 'overtime_minutes' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <!-- WORK TIME with sort -->
            <th class="p-2 text-center">
                <div class="flex items-center justify-center gap-1 cursor-pointer group" @click="setSort('hours')">
                    <span>WORK TIME</span>
                    <i class="fa-solid opacity-0 group-hover:opacity-100 ml-1 transition-opacity"
                        :class="{
                            'fa-arrow-down': sortBy !== 'hours' || (sortBy === 'hours' && sortAsc), 
                            'fa-arrow-up': sortBy === 'hours' && !sortAsc
                        }"></i>
                </div>
            </th>
            
            <th class="p-2 text-center">ACTIONS</th>
        </tr>
    </thead>

                                <tbody>
                                    <template x-if="paginatedList.length === 0">
                                        <tr class="border-b border-gray-300 text-sm text-center">
                                            <td colspan="11" class="p-2 text-gray-500">No data available</td>
                                        </tr>
                                    </template>

                                    <template x-for="time in paginatedList" :key="time.time_id">
                                        <tr class="border-b border-gray-300 md:text-xs text-sm text-center hover:bg-gray-50 transition-colors duration-150"
                                        :class="{ 'text-gray-500 bg-gray-50/50': time.is_hidden === '1' }">
                                            <!-- Select Checkbox -->
                                            <td class="px-4 py-3">
                                                <input type="checkbox" @click="toggleSelection(time.time_id)"
                                                    :checked="selectedTrainees.includes(time.time_id)"
                                                    :disabled="time.is_hidden === '1'"
                                                    class="h-4 w-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                                            </td>
                                            
                                            <!-- Student ID -->
                                            <td class="p-3 font-mono text-sm font-medium text-gray-700" x-text="time.student_number"></td>
                                            
                                            <!-- Last Name -->
                                            <td class="p-3 text-gray-800" x-text="time.lastname"></td>
                                            
                                            <!-- First Name -->
                                            <td class="p-3 text-gray-800" x-text="time.firstname"></td>
                                            
                                            <!-- Time In -->
                                            <td class="p-3">
                                                <div class="flex flex-col items-center">
                                                    <span class="text-sm font-medium text-gray-700" 
                                                        x-text="formatDateTime(time.time_in)"></span>
                                                    <div x-show="time.late_minutes > 0" 
                                                        class="mt-1 text-xs text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-full">
                                                        <i class="fas fa-clock mr-1"></i>
                                                        <span>Expected: </span>
                                                        <span x-text="getExpectedTimeIn(time)"></span>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <!-- Time Out -->
                                            <td class="p-3">
                                                <div class="flex flex-col items-center">
                                                    <span class="text-sm font-medium text-gray-700" 
                                                        x-text="formatDateTime(time.time_out)"></span>
                                                    <div x-show="time.overtime_minutes > 0" 
                                                        class="mt-1 text-xs text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full">
                                                        <i class="fas fa-business-time mr-1"></i>
                                                        <span>Expected: </span>
                                                        <span x-text="getExpectedTimeOut(time)"></span>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <!-- Status Column with Badge -->
                                            <td class="p-3">
                <div class="flex justify-center">
                    <!-- On Time Badge -->
                    <div x-show="getTimeStatus(time) === 'On Time'"
                         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border 
                                bg-green-100 text-green-800 border-green-200 transition-all duration-300 
                                hover:shadow-md hover:-translate-y-0.5 cursor-help"
                         @mouseenter="showTableTooltip($event, getTooltipContent(time, 'status'))"
                         @mouseleave="hideTableTooltip(100)">
                        <i class="fas fa-check-circle mr-1.5 text-xs"></i>
                        <span x-text="getTimeStatus(time)"></span>
                    </div>
                    
                    <!-- Late Badge -->
                    <div x-show="getTimeStatus(time) === 'Late'"
                         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border 
                                bg-yellow-100 text-yellow-800 border-yellow-200 transition-all duration-300 
                                hover:shadow-md hover:-translate-y-0.5 cursor-help"
                         @mouseenter="showTableTooltip($event, getTooltipContent(time, 'status'))"
                         @mouseleave="hideTableTooltip(100)">
                        <i class="fas fa-clock mr-1.5 text-xs"></i>
                        <span x-text="getTimeStatus(time)"></span>
                    </div>
                    
                    <!-- Overtime Badge -->
                    <div x-show="getTimeStatus(time) === 'Overtime'"
                         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border 
                                bg-purple-100 text-purple-800 border-purple-200 transition-all duration-300 
                                hover:shadow-md hover:-translate-y-0.5 cursor-help"
                         @mouseenter="showTableTooltip($event, getTooltipContent(time, 'status'))"
                         @mouseleave="hideTableTooltip(100)">
                        <i class="fas fa-business-time mr-1.5 text-xs"></i>
                        <span x-text="getTimeStatus(time)"></span>
                    </div>
                </div>
            </td>
            
            <!-- Late Column with Tooltip -->
            <td class="p-3">
                <div x-show="time.late_minutes > 0" 
                     class="flex justify-center">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium 
                                bg-gradient-to-r from-yellow-50 to-yellow-100 text-yellow-800 border border-yellow-200 
                                transition-all duration-300 hover:shadow-md hover:scale-105 cursor-help"
                         @mouseenter="showTableTooltip($event, getTooltipContent(time, 'late'))"
                         @mouseleave="hideTableTooltip(100)">
                        <i class="fas fa-clock mr-1.5 text-xs"></i>
                        <span class="font-bold" x-text="formatMinutes(time.late_minutes)"></span>
                    </div>
                </div>
                
                <div x-show="!time.late_minutes || time.late_minutes == 0" 
                     class="text-gray-400 text-xs flex justify-center items-center h-full">
                    <span class="opacity-70">-</span>
                </div>
            </td>
            
            <!-- Overtime Column with Tooltip -->
            <td class="p-3">
                <div x-show="time.overtime_minutes > 0" 
                     class="flex justify-center">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium 
                                bg-gradient-to-r from-purple-50 to-purple-100 text-purple-800 border border-purple-200 
                                transition-all duration-300 hover:shadow-md hover:scale-105 cursor-help"
                         @mouseenter="showTableTooltip($event, getTooltipContent(time, 'overtime'))"
                         @mouseleave="hideTableTooltip(100)">
                        <i class="fas fa-business-time mr-1.5 text-xs"></i>
                        <span class="font-bold" x-text="formatMinutes(time.overtime_minutes)"></span>
                    </div>
                </div>
                
                <div x-show="!time.overtime_minutes || time.overtime_minutes == 0" 
                     class="text-gray-400 text-xs flex justify-center items-center h-full">
                    <span class="opacity-70">-</span>
                </div>
            </td>
                                            
                                            <!-- Work Time -->
                                            <td class="p-3">
                                                <div class="flex flex-col items-center">
                                                    <div class="text-sm font-medium text-gray-800 mb-1" 
                                                        x-text="formatHours(time.hours)"></div>
                                                    <div class="text-xs text-gray-500">
                                                        <span x-show="time.lunch_minutes > 0">
                                                            <i class="fas fa-utensils text-amber-500 mr-1"></i>
                                                            <span x-text="formatMinutes(time.lunch_minutes)"></span> lunch
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <!-- Actions -->
                                            <td class="p-3">
                                                <div class="flex items-center justify-center gap-2">
                                                    <!-- Edit Button with Tooltip -->
                                                    <div class="relative group">
                                                        <button class="w-8 h-8 flex items-center justify-center text-blue-600 hover:text-blue-800 
                                                                    hover:bg-blue-50 rounded-lg transition-all duration-200"
                                                                @click="modalEdit = true;
                                                                        time_id = time.time_id;
                                                                        trainee_id = time.trainee_id;
                                                                        time_in = time.time_in;
                                                                        time_out = time.time_out;"
                                                                :disabled="time.is_hidden === '1'"
                                                                :class="{ 'opacity-50 cursor-not-allowed': time.is_hidden === '1' }">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </button>
                                                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2 py-1 
                                                                    bg-gray-800 text-white text-xs rounded opacity-0 invisible 
                                                                    group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                                            Edit Record
                                                            <div class="absolute top-full left-1/2 -translate-x-1/2 
                                                                        border-4 border-transparent border-t-gray-800"></div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Delete Button with Tooltip -->
                                                    <div class="relative group">
                                                        <button class="w-8 h-8 flex items-center justify-center text-red-600 hover:text-red-800 
                                                                    hover:bg-red-50 rounded-lg transition-all duration-200"
                                                                @click="deleteTime(time)"
                                                                :disabled="time.is_hidden === '1'"
                                                                :class="{ 'opacity-50 cursor-not-allowed': time.is_hidden === '1' }">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2 py-1 
                                                                    bg-gray-800 text-white text-xs rounded opacity-0 invisible 
                                                                    group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                                            Delete Record
                                                            <div class="absolute top-full left-1/2 -translate-x-1/2 
                                                                        border-4 border-transparent border-t-gray-800"></div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- View Details Button with Tooltip -->
                                                    <div class="relative group">
                                                        <button class="w-8 h-8 flex items-center justify-center text-green-600 hover:text-green-800 
                                                                    hover:bg-green-50 rounded-lg transition-all duration-200"
                                                                @click="viewTimeDetails(time)"
                                                                :disabled="time.is_hidden === '1'"
                                                                :class="{ 'opacity-50 cursor-not-allowed': time.is_hidden === '1' }">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </button>
                                                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2 py-1 
                                                                    bg-gray-800 text-white text-xs rounded opacity-0 invisible 
                                                                    group-hover:opacity-100 group-hover:visible transition-all duration-200 whitespace-nowrap">
                                                            View Details
                                                            <div class="absolute top-full left-1/2 -translate-x-1/2 
                                                                        border-4 border-transparent border-t-gray-800"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="tableTooltip.visible && tableTooltip.content"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 scale-95"
     x-transition:enter-end="opacity-100 scale-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 scale-100"
     x-transition:leave-end="opacity-0 scale-95"
     class="absolute z-50 pointer-events-none min-w-[200px] max-w-[280px] bg-gray-900 text-white text-sm rounded-lg shadow-2xl border border-gray-700"
     :style="{
         'left': tableTooltip.x + 'px',
         'top': tableTooltip.y + 'px',
         'transform': tableTooltip.transform
     }"
     x-cloak>
    
    <!-- Tooltip Arrow -->
    <div class="absolute w-0 h-0 border-8 border-transparent"
         :class="{
             'bottom-0 left-1/2 -translate-x-1/2 translate-y-full border-t-gray-900': tableTooltip.arrowPosition === 'top',
             'top-0 left-1/2 -translate-x-1/2 -translate-y-full border-b-gray-900': tableTooltip.arrowPosition === 'bottom',
             'right-0 top-1/2 translate-x-full -translate-y-1/2 border-l-gray-900': tableTooltip.arrowPosition === 'left',
             'left-0 top-1/2 -translate-x-full -translate-y-1/2 border-r-gray-900': tableTooltip.arrowPosition === 'right'
         }">
    </div>
    
    <!-- Tooltip Content -->
    <div class="px-3 py-2" x-html="tableTooltip.content"></div>
</div>
</div>

                            <!-- Pagination -->
                            <div class="flex justify-between items-center p-2 mt-4">
                                <!-- Showing Items Text -->
                                <span class="text-sm text-gray-600"
                                    x-text="'Showing ' + (paginatedList.length === 0 ? 0 : ((currentPage - 1) * perPage + 1)) + 
                                ' to ' + (paginatedList.length === 0 ? 0 : Math.min(currentPage * perPage, filteredList.length)) + 
                                ' of ' + filteredList.length + ' entries'">
                                </span>

                                <div class="flex items-center gap-3">
                                    <!-- Delete Button -->
                                    <div x-show="selectedTrainees.length > 0 && paginatedList.length > 0"
                                        class="flex items-center gap-3">
                                        <span x-text="selectedTrainees.length + ' record(s) selected'"></span>
                                        <button class="bg-red-600 text-white px-2 py-1 rounded" x-on:click="deleteSelectedTime()">
                                            Delete Selected
                                        </button>
                                    </div>

                                    <!-- Pagination Controls -->
                                    <div class="flex items-center space-x-1 text-sm" x-data="{ 
                                        showPageInput: false, 
                                        pageInput: '',
                                        tempCurrentPage: 1 
                                    }">
                                        <!-- Previous Button -->
                                        <button @click="changePage(currentPage - 1)"
                                            :disabled="currentPage === 1"
                                            class="px-3 py-1 rounded border bg-gray-100 text-gray-500 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                                            &lt;
                                        </button>

                                        <!-- Page Numbers -->
                                        <template x-for="page in getPaginationRange()" :key="page">
                                            <template x-if="page === '...'">
                                                <!-- Clickable "..." Button -->
                                                <button @click="showPageInput = true; tempCurrentPage = currentPage; pageInput = ''"
                                                    class="px-3 py-1 rounded border bg-white text-gray-700 hover:bg-gray-100 transition-colors relative">
                                                    ...
                                                    <!-- Page Input Modal -->
                                                    <div x-show="showPageInput" x-transition
                                                        class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 z-50">
                                                        <div class="bg-white border border-gray-300 rounded-lg shadow-lg p-3 w-48">
                                                            <div class="flex items-center justify-between mb-2">
                                                                <span class="text-sm font-medium">Jump to Page</span>
                                                                <button @click="showPageInput = false" class="text-gray-500 hover:text-gray-700">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </div>
                                                            <div class="flex gap-2">
                                                                <input type="number" 
                                                                    x-model="pageInput"
                                                                    @keyup.enter="
                                                                        const pageNum = parseInt(pageInput);
                                                                        if (pageNum >= 1 && pageNum <= totalPages) {
                                                                            changePage(pageNum);
                                                                            showPageInput = false;
                                                                        }
                                                                    "
                                                                    class="w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500"
                                                                    placeholder="Page number"
                                                                    min="1"
                                                                    :max="totalPages"
                                                                    autofocus>
                                                                <button @click="
                                                                        const pageNum = parseInt(pageInput);
                                                                        if (pageNum >= 1 && pageNum <= totalPages) {
                                                                            changePage(pageNum);
                                                                            showPageInput = false;
                                                                        }
                                                                    "
                                                                    class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition-colors">
                                                                    Go
                                                                </button>
                                                            </div>
                                                            <div class="text-xs text-gray-500 mt-2 text-center">
                                                                Total: <span x-text="totalPages"></span> pages
                                                            </div>
                                                        </div>
                                                    </div>
                                                </button>
                                            </template>
                                            <template x-if="page !== '...'">
                                                <button @click="changePage(page)"
                                                    class="px-3 py-1 rounded border transition-colors"
                                                    :class="{
                                                        'bg-ueRed text-white font-bold hover:bg-red-700': currentPage === page, 
                                                        'bg-white text-gray-700 hover:bg-gray-100': currentPage !== page
                                                    }"
                                                    x-text="page"></button>
                                            </template>
                                        </template>

                                        <!-- Next Button -->
                                        <button @click="changePage(currentPage + 1)"
                                            :disabled="currentPage === totalPages"
                                            class="px-3 py-1 rounded border bg-gray-100 text-gray-500 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                                            &gt;
                                        </button>

                                        <!-- Page Input (Alternative - Always visible) -->
                                        <div class="flex items-center space-x-2 ml-2">
                                            <span class="text-sm text-gray-600">Go to:</span>
                                            <input type="number" 
                                                x-model="currentPage"
                                                @change="
                                                    const pageNum = parseInt($event.target.value);
                                                    if (pageNum >= 1 && pageNum <= totalPages) {
                                                        changePage(pageNum);
                                                    } else {
                                                        $event.target.value = currentPage;
                                                    }
                                                "
                                                @keyup.enter="
                                                    const pageNum = parseInt($event.target.value);
                                                    if (pageNum >= 1 && pageNum <= totalPages) {
                                                        changePage(pageNum);
                                                    } else {
                                                        $event.target.value = currentPage;
                                                    }
                                                "
                                                class="w-16 border border-gray-300 rounded px-2 py-1 text-sm text-center focus:outline-none focus:ring-1 focus:ring-blue-500"
                                                min="1"
                                                :max="totalPages">
                                            <span class="text-sm text-gray-600">of <span x-text="totalPages"></span></span>
                                        </div>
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


        <!-- Blocker for modalShow -->
        <div class="fixed inset-0 bg-black bg-opacity-50 z-10"
            x-show="modalAdd || modalEdit || viewModal || alertMessage">
        </div>

        <!-- Add Time Record Modal -->
        <div class="fixed top-0 left-0 w-full h-full flex items-center justify-center z-50 bg-black bg-opacity-50"
            x-show="modalAdd"
            x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-[55%] max-h-[90vh] overflow-y-auto"
                x-on:click.outside="modalAdd = false; clearFormInput(); clearFormErrMsg()">
                
                <!-- Fixed Header -->
                <div class="sticky top-0 z-10 flex items-center text-white p-6 border-b border-gray-200 bg-gradient-to-r from-blue-600 to-blue-700 rounded-t-xl">
                    <h1 class="font-bold text-2xl flex items-center gap-3">
                        <i class="fas fa-clock"></i>
                        ADD TIME RECORD
                    </h1>
                    <button class="ml-auto text-white hover:text-gray-200" 
                            @click="modalAdd = false; clearFormInput(); clearFormErrMsg()">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <div class="relative px-10 py-6">
                    <form @submit.prevent="submitTimeForm">
                        <div class="grid grid-cols-2 gap-6">
                            <!-- Left Column -->
                            <div class="space-y-4">
                                <!-- Trainee Selection -->
                                <div class="flex flex-col justify-between gap-2">
                                    <label for="trainee_id" class="font-semibold text-gray-700 flex items-center gap-2">
                                        <i class="fas fa-user text-blue-600"></i>
                                        Trainee
                                    </label>
                                    <select
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        :class="ojtErrMsg.length > 0 ? 'border-red-500 ring-2 ring-red-100' : 'border-gray-300'"
                                        name="trainee_id"
                                        x-model="trainee_id"
                                        @change="validateForm(); updateSchedulePreview()"
                                        required>
                                        <option value="" disabled selected>Select Trainee</option>
                                        <template x-for="trainee in traineeIDList" :key="trainee.trainee_id">
                                            <option :value="trainee.trainee_id" 
                                                    x-text="`${trainee.firstname} ${trainee.lastname} (${trainee.student_number})`">
                                            </option>
                                        </template>
                                    </select>
                                    <div class="mt-1 mb-2 text-red-600 text-sm">
                                        <template x-for="error in ojtErrMsg" :key="error">
                                            <p x-text="error" class="flex items-center gap-1">
                                                <i class="fas fa-exclamation-circle"></i>
                                            </p>
                                        </template>
                                    </div>
                                </div>

                                <!-- Schedule Info (Display only) -->
                                <div x-show="trainee_id" class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                                    <h4 class="font-semibold text-blue-800 mb-2 flex items-center gap-2">
                                        <i class="fas fa-calendar-alt"></i>
                                        Trainee Schedule
                                    </h4>
                                    <div class="grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <div class="text-gray-600">Work Hours:</div>
                                            <div class="font-medium text-blue-700" 
                                                x-text="getTraineeSchedule(trainee_id) ? 
                                                        formatTimeDisplay(getTraineeSchedule(trainee_id).time_in, getTraineeSchedule(trainee_id).time_out) : 
                                                        '8:00 AM - 5:00 PM'">
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-gray-600">Lunch:</div>
                                            <div class="font-medium text-amber-600" 
                                                x-text="getTraineeSchedule(trainee_id) && getTraineeSchedule(trainee_id).lunch_start ? 
                                                        formatTimeDisplay(getTraineeSchedule(trainee_id).lunch_start, getTraineeSchedule(trainee_id).lunch_end) : 
                                                        '12:00 PM - 1:00 PM'">
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-gray-600">Overtime:</div>
                                            <div class="font-medium" 
                                                :class="getTraineeSchedule(trainee_id) && getTraineeSchedule(trainee_id).allow_overtime ? 'text-green-600' : 'text-gray-500'">
                                                <span x-text="getTraineeSchedule(trainee_id) && getTraineeSchedule(trainee_id).allow_overtime ? 'Allowed ✓' : 'Not Allowed ✗'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="space-y-4">
                                <!-- Time In (with current time) -->
                                <div class="flex flex-col justify-between gap-2">
                                    <div class="flex justify-between items-center">
                                        <label for="time_in" class="font-semibold text-gray-700 flex items-center gap-2">
                                            <i class="fas fa-sign-in-alt text-green-600"></i>
                                            Time In
                                        </label>
                                        <button type="button" 
                                                class="text-xs text-blue-600 hover:text-blue-800 flex items-center gap-1"
                                                @click="time_in = getCurrentDateTime()">
                                            <i class="fas fa-sync-alt"></i>
                                            Set to Current Time
                                        </button>
                                    </div>
                                    <input type="datetime-local"
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        name="time_in"
                                        x-model="time_in"
                                        @input="updateSchedulePreview()"
                                        required>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-clock text-green-500"></i>
                                        Current time is automatically set
                                    </p>
                                </div>

                                <!-- Time Out -->
                                <div class="flex flex-col justify-between gap-2">
                                    <label for="time_out" class="font-semibold text-gray-700 flex items-center gap-2">
                                        <i class="fas fa-sign-out-alt text-red-600"></i>
                                        Time Out
                                    </label>
                                    <input type="datetime-local"
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        name="time_out"
                                        x-model="time_out"
                                        @input="updateSchedulePreview()">
                                    <p class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-info-circle text-blue-500"></i>
                                        Leave blank for ongoing time tracking
                                    </p>
                                </div>

                                <!-- Status Preview -->
                                <div x-show="time_in && trainee_id" class="bg-gradient-to-r from-gray-50 to-gray-100 border border-gray-300 rounded-xl p-4">
                                    <h4 class="font-semibold text-gray-800 mb-2 flex items-center gap-2">
                                        <i class="fas fa-chart-line"></i>
                                        Status Preview
                                    </h4>
                                    <div class="space-y-2">
                                        <div class="flex justify-between items-center">
                                            <span class="text-gray-600">Expected Time In:</span>
                                            <span class="font-medium" x-text="getTraineeSchedule(trainee_id) ? formatTime(getTraineeSchedule(trainee_id).time_in) : '8:00 AM'"></span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="text-gray-600">Your Time In:</span>
                                            <span class="font-medium" x-text="formatTimeFromDateTime(time_in)"></span>
                                        </div>
                                        <div class="mt-3 space-x-2">
    <div x-show="calculateLateMinutes() <= 0" 
         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-300 
                hover:transform hover:-translate-y-0.5 hover:shadow-md
                bg-green-100 text-green-800 border-green-200">
        <i class="fas fa-check-circle mr-1.5 text-xs"></i>
        <span>On Time</span>
    </div>

    <div x-show="calculateLateMinutes() > 0" 
         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-300 
                hover:transform hover:-translate-y-0.5 hover:shadow-md
                bg-yellow-100 text-yellow-800 border-yellow-200">
        <i class="fas fa-clock mr-1.5 text-xs"></i>
        <span>Late</span>
    </div>

    <div x-show="time_out && calculateOvertimeMinutes() > 0" 
         class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-300 
                hover:transform hover:-translate-y-0.5 hover:shadow-md
                bg-purple-100 text-purple-800 border-purple-200">
        <i class="fas fa-business-time mr-1.5 text-xs"></i>
        <span>Overtime</span>
    </div>
</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 mt-8 border-t border-gray-200 pt-6">
                            <button type="button" 
                                    class="px-6 py-3 text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-md transition-all duration-300 flex items-center gap-2"
                                    x-on:click="modalAdd = false; clearFormInput(); clearFormErrMsg()">
                                <i class="fas fa-times"></i>
                                Cancel
                            </button>

                            <button type="submit" 
                                    class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2">
                                <i class="fas fa-check"></i>
                                Add Time Record
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Edit Time Record Modal -->
        <div class="fixed top-0 left-0 w-full h-full flex items-center justify-center z-50 bg-black bg-opacity-50"
            x-show="modalEdit"
            x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-[55%] max-h-[90vh] overflow-y-auto"
                x-on:click.outside="modalEdit = false; clearFormInput(); clearFormErrMsg()">
                
                <!-- Fixed Header -->
                <div class="sticky top-0 z-10 flex items-center text-white p-6 border-b border-gray-200 bg-gradient-to-r from-blue-600 to-blue-700 rounded-t-xl">
                    <h1 class="font-bold text-2xl flex items-center gap-3">
                        <i class="fas fa-edit"></i>
                        EDIT TIME RECORD
                    </h1>
                    <button class="ml-auto text-white hover:text-gray-200" 
                            @click="modalEdit = false; clearFormInput(); clearFormErrMsg()">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <div class="relative px-10 py-6">
                    <form @submit.prevent="submitEditForm">
                        <input type="hidden" x-model="time_id" name="time_id">
                        
                        <div class="grid grid-cols-2 gap-6">
                            <!-- Left Column -->
                            <div class="space-y-4">
                                <!-- Trainee Selection -->
                                <div class="flex flex-col justify-between gap-2">
                                    <label for="edit_trainee_id" class="font-semibold text-gray-700 flex items-center gap-2">
                                        <i class="fas fa-user text-blue-600"></i>
                                        Trainee
                                    </label>
                                    <select
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        name="trainee_id"
                                        x-model="trainee_id"
                                        @change="updateSchedulePreview()"
                                        required>
                                        <option value="" disabled>Select Trainee</option>
                                        <template x-for="trainee in traineeIDList" :key="trainee.trainee_id">
                                            <option :value="trainee.trainee_id" 
                                                    :selected="trainee.trainee_id == trainee_id"
                                                    x-text="`${trainee.firstname} ${trainee.lastname} (${trainee.student_number})`">
                                            </option>
                                        </template>
                                    </select>
                                </div>

                                <!-- Current Status Display -->
                                <div class="bg-gray-50 border border-gray-300 rounded-xl p-4">
                                    <h4 class="font-semibold text-gray-800 mb-2 flex items-center gap-2">
                                        <i class="fas fa-info-circle"></i>
                                        Current Record Status
                                    </h4>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Late Minutes:</span>
                                            <span class="font-medium text-yellow-600" 
                                                x-text="late_minutes > 0 ? formatMinutes(late_minutes) : 'None'"></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Overtime:</span>
                                            <span class="font-medium text-purple-600" 
                                                x-text="overtime_minutes > 0 ? formatMinutes(overtime_minutes) : 'None'"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="space-y-4">
                                <!-- Time In -->
                                <div class="flex flex-col justify-between gap-2">
                                    <label for="edit_time_in" class="font-semibold text-gray-700 flex items-center gap-2">
                                        <i class="fas fa-sign-in-alt text-green-600"></i>
                                        Time In
                                    </label>
                                    <input type="datetime-local"
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        name="time_in"
                                        :value="formatDateTimeNoSeconds(time_in)"
                                        @input="time_in = $event.target.value; updateSchedulePreview()"
                                        required>
                                </div>

                                <!-- Time Out with Set Current Time Button -->
                                <div class="flex flex-col justify-between gap-2">
                                    <div class="flex justify-between items-center">
                                        <label for="edit_time_out" class="font-semibold text-gray-700 flex items-center gap-2">
                                            <i class="fas fa-sign-out-alt text-red-600"></i>
                                            Time Out
                                        </label>
                                        <button type="button" 
                                                class="text-xs text-blue-600 hover:text-blue-800 flex items-center gap-1"
                                                @click="time_out = getCurrentDateTime()">
                                            <i class="fas fa-sync-alt"></i>
                                            Set to Current Time
                                        </button>
                                    </div>
                                    <input type="datetime-local"
                                        class="pl-3 p-3 border-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                                        name="time_out"
                                        :value="formatDateTimeNoSeconds(time_out)"
                                        @input="time_out = $event.target.value; updateSchedulePreview()">
                                    <div x-show="!time_out || time_out === '0000-00-00 00:00:00'" 
                                        class="text-xs text-amber-600 mt-1 flex items-center gap-1">
                                        <i class="fas fa-exclamation-circle"></i>
                                        No time out recorded yet. Click "Set to Current Time" to add one.
                                    </div>
                                </div>

                                <!-- Quick Actions -->
                                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-4">
                                    <h4 class="font-semibold text-blue-800 mb-3 flex items-center gap-2">
                                        <i class="fas fa-bolt"></i>
                                        Quick Actions
                                    </h4>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" 
                                                class="px-3 py-2 text-sm bg-green-100 text-green-800 hover:bg-green-200 rounded-lg transition-all duration-200 flex items-center gap-2"
                                                @click="time_out = ''">
                                            <i class="fas fa-ban"></i>
                                            Clear Time Out
                                        </button>
                                        <button type="button" 
                                                class="px-3 py-2 text-sm bg-blue-100 text-blue-800 hover:bg-blue-200 rounded-lg transition-all duration-200 flex items-center gap-2"
                                                @click="time_out = getCurrentDateTime()">
                                            <i class="fas fa-clock"></i>
                                            Set Current Time
                                        </button>
                                        <button type="button" 
                                                class="px-3 py-2 text-sm bg-purple-100 text-purple-800 hover:bg-purple-200 rounded-lg transition-all duration-200 flex items-center gap-2"
                                                @click="calculateSuggestedTimeOut()">
                                            <i class="fas fa-calculator"></i>
                                            Calculate End Time
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 mt-8 border-t border-gray-200 pt-6">
                            <button type="button" 
                                    class="px-6 py-3 text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-md transition-all duration-300 flex items-center gap-2"
                                    x-on:click="modalEdit = false; clearFormInput(); clearFormErrMsg()">
                                <i class="fas fa-times"></i>
                                Cancel
                            </button>

                            <button type="submit" 
                                    class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow-md transition-all duration-300 flex items-center gap-2">
                                <i class="fas fa-save"></i>
                                Update Record
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Centered Light Mode View Details Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-show="viewModal" x-cloak>
    <!-- Overlay -->
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300"
        @click="closeViewModal()">
    </div>

    <!-- Modal Container -->
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden transform transition-all duration-300"
         :class="viewModal ? 'scale-100 opacity-100' : 'scale-95 opacity-0'">
        
        <!-- Header -->
        <div class="sticky top-0 z-10 bg-gradient-to-r from-green-500 to-emerald-600 text-white p-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                        <i class="fas fa-clock text-xl"></i>
                    </div>
                    <div>
                        <h1 class="font-bold text-xl">Time Record Details</h1>
                        <p class="text-sm text-emerald-100 opacity-90">Complete attendance information</p>
                    </div>
                </div>
                <button @click="closeViewModal()" 
                        class="p-2 hover:bg-white/10 rounded-lg transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
        </div>
        
        <!-- Content with Scrollbar -->
        <div class="overflow-y-auto p-6 space-y-6 max-h-[calc(90vh-80px)]
                   [&::-webkit-scrollbar]:w-2 
                   [&::-webkit-scrollbar-track]:bg-gray-100 
                   [&::-webkit-scrollbar-thumb]:bg-gray-300 
                   [&::-webkit-scrollbar-thumb]:rounded-full 
                   [&::-webkit-scrollbar-thumb:hover]:bg-gray-400">
            
            <!-- Loading State -->
            <div x-show="!selectedTime" class="p-10 flex flex-col items-center justify-center">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-green-600 mb-4"></div>
                <p class="text-gray-600">Loading time record details...</p>
            </div>
            
            <!-- Content (only show when selectedTime exists) -->
            <div x-show="selectedTime" class="space-y-8">
                <!-- Top Section - Trainee Info & Status -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Trainee Information Card -->
                    <div class="lg:col-span-2 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-xl p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="bg-blue-100 p-2 rounded-lg">
                                <i class="fas fa-user-graduate text-blue-600"></i>
                            </div>
                            <h2 class="font-bold text-lg text-gray-800">Trainee Information</h2>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm text-gray-600 mb-1">Name</div>
                                <div class="font-semibold text-lg text-gray-900" 
                                     x-text="selectedTime ? `${selectedTime.firstname} ${selectedTime.lastname}` : 'Loading...'"></div>
                            </div>
                            <div>
                                <div class="text-sm text-gray-600 mb-1">Student ID</div>
                                <div class="font-mono font-semibold text-blue-700" 
                                     x-text="selectedTime ? selectedTime.student_number : 'Loading...'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Card -->
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 border border-gray-200 rounded-xl p-5 flex items-center justify-center">
                        <div x-show="selectedTime && getTimeStatus(selectedTime) === 'On Time'"
                             class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-sm font-bold border-2 
                                    bg-gradient-to-r from-green-100 to-emerald-100 border-emerald-300 text-emerald-800 
                                    shadow-lg shadow-emerald-200">
                            <i class="fas fa-check-circle"></i>
                            <span x-text="selectedTime ? getTimeStatus(selectedTime) : 'Loading...'"></span>
                        </div>
                        
                        <div x-show="selectedTime && getTimeStatus(selectedTime) === 'Late'"
                             class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-sm font-bold border-2 
                                    bg-gradient-to-r from-yellow-100 to-amber-100 border-amber-300 text-amber-800 
                                    shadow-lg shadow-amber-200">
                            <i class="fas fa-clock"></i>
                            <span x-text="selectedTime ? getTimeStatus(selectedTime) : 'Loading...'"></span>
                        </div>
                        
                        <div x-show="selectedTime && getTimeStatus(selectedTime) === 'Overtime'"
                             class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-sm font-bold border-2 
                                    bg-gradient-to-r from-purple-100 to-indigo-100 border-indigo-300 text-indigo-800 
                                    shadow-lg shadow-indigo-200">
                            <i class="fas fa-business-time"></i>
                            <span x-text="selectedTime ? getTimeStatus(selectedTime) : 'Loading...'"></span>
                        </div>
                    </div>
                </div>

                <!-- Time Details Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Time In Card -->
                    <div class="bg-gradient-to-br from-green-50 to-emerald-50 border border-green-200 rounded-xl p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="bg-green-100 p-2 rounded-lg">
                                <i class="fas fa-sign-in-alt text-green-600"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800">Time In Details</h3>
                                <p class="text-sm text-gray-600">Clock-in information</p>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="bg-white p-3 rounded-lg border border-green-100">
                                <div class="text-xs text-gray-500 mb-1">Actual Time</div>
                                <div class="font-bold text-lg text-gray-800" 
                                     x-text="selectedTime ? formatDateTime(selectedTime.time_in) : 'Loading...'"></div>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-blue-100">
                                <div class="text-xs text-gray-500 mb-1">Expected Time</div>
                                <div class="font-medium text-blue-700" 
                                     x-text="selectedTime ? getExpectedTimeIn(selectedTime) : 'Loading...'"></div>
                            </div>
                            <div x-show="selectedTime && selectedTime.late_minutes > 0" 
                                 class="bg-yellow-50 p-3 rounded-lg border border-yellow-200">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-xs text-yellow-700 mb-1">Late Duration</div>
                                        <div class="font-bold text-yellow-800" 
                                             x-text="selectedTime ? formatMinutes(selectedTime.late_minutes) : 'Loading...'"></div>
                                    </div>
                                    <div class="text-yellow-600">
                                        <i class="fas fa-clock text-xl"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Time Out Card -->
                    <div class="bg-gradient-to-br from-red-50 to-pink-50 border border-red-200 rounded-xl p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="bg-red-100 p-2 rounded-lg">
                                <i class="fas fa-sign-out-alt text-red-600"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800">Time Out Details</h3>
                                <p class="text-sm text-gray-600">Clock-out information</p>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="bg-white p-3 rounded-lg border border-red-100">
                                <div class="text-xs text-gray-500 mb-1">Actual Time</div>
                                <div class="font-bold text-lg text-gray-800" 
                                     x-text="selectedTime ? (selectedTime.time_out !== '0000-00-00 00:00:00' ? formatDateTime(selectedTime.time_out) : 'Not yet clocked out') : 'Loading...'">
                                </div>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-blue-100">
                                <div class="text-xs text-gray-500 mb-1">Expected Time</div>
                                <div class="font-medium text-blue-700" 
                                     x-text="selectedTime ? getExpectedTimeOut(selectedTime) : 'Loading...'"></div>
                            </div>
                            <div x-show="selectedTime && selectedTime.overtime_minutes > 0" 
                                 class="bg-purple-50 p-3 rounded-lg border border-purple-200">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-xs text-purple-700 mb-1">Overtime Duration</div>
                                        <div class="font-bold text-purple-800" 
                                             x-text="selectedTime ? formatMinutes(selectedTime.overtime_minutes) : 'Loading...'"></div>
                                    </div>
                                    <div class="text-purple-600">
                                        <i class="fas fa-bolt text-xl"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Work Summary Section -->
                <div class="bg-gradient-to-r from-gray-50 to-gray-100 border border-gray-200 rounded-xl p-5">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-purple-100 p-2 rounded-lg">
                            <i class="fas fa-chart-line text-purple-600"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-lg text-gray-800">Work Summary</h2>
                            <p class="text-sm text-gray-600">Total hours and breakdown</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Total Hours -->
                        <div class="bg-white p-4 rounded-xl border border-purple-200 text-center">
                            <div class="text-3xl font-bold text-purple-700 mb-2" 
                                 x-text="selectedTime ? selectedTime.hours.toFixed(2) : '0.00'"></div>
                            <div class="text-sm text-gray-600">Total Hours</div>
                            <div class="text-xs text-gray-500 mt-1" 
                                 x-text="selectedTime ? formatHours(selectedTime.hours) : 'Loading...'"></div>
                        </div>
                        
                        <!-- Lunch Break -->
                        <div class="bg-white p-4 rounded-xl border border-amber-200 text-center">
                            <div class="text-2xl font-bold text-amber-700 mb-2" 
                                 x-text="selectedTime ? formatMinutes(selectedTime.lunch_minutes) : '0m'"></div>
                            <div class="text-sm text-gray-600">Lunch Break</div>
                            <div class="text-xs text-gray-500 mt-1">Standard 60-minute break</div>
                        </div>
                        
                        <!-- Net Hours -->
                        <div class="bg-white p-4 rounded-xl border border-blue-200 text-center">
                            <div class="text-2xl font-bold text-blue-700 mb-2" 
                                 x-text="selectedTime ? (selectedTime.hours - (selectedTime.lunch_minutes / 60)).toFixed(2) : '0.00'">
                            </div>
                            <div class="text-sm text-gray-600">Net Work Hours</div>
                            <div class="text-xs text-gray-500 mt-1">Total minus lunch break</div>
                        </div>
                    </div>
                    
                    <!-- Hours Breakdown -->
                    <div class="mt-6 pt-6 border-t border-gray-300">
                        <div class="text-sm font-medium text-gray-700 mb-3">Hours Breakdown</div>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full bg-green-500"></div>
                                    <span class="text-sm text-gray-600">Regular Hours</span>
                                </div>
                                <span class="font-medium text-gray-800" 
                                      x-text="selectedTime ? formatHours(Math.max(0, selectedTime.hours - (selectedTime.overtime_minutes / 60))) : 'Loading...'">
                                </span>
                            </div>
                            <div x-show="selectedTime && selectedTime.overtime_minutes > 0" class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full bg-purple-500"></div>
                                    <span class="text-sm text-gray-600">Overtime Hours</span>
                                </div>
                                <span class="font-medium text-purple-700" 
                                      x-text="selectedTime ? formatMinutes(selectedTime.overtime_minutes) : 'Loading...'"></span>
                            </div>
                            <div class="flex items-center justify-between pt-3 border-t border-gray-200">
                                <span class="font-medium text-gray-800">Total Duration</span>
                                <span class="font-bold text-lg text-gray-900" 
                                      x-text="selectedTime ? formatHours(selectedTime.hours) : 'Loading...'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status Indicators -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Late Status Indicator -->
                    <div class="bg-gradient-to-r from-yellow-50 to-amber-50 border border-yellow-200 rounded-xl p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div x-show="selectedTime && selectedTime.is_late == '1'" class="bg-yellow-100 p-2 rounded-lg">
                                <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                            </div>
                            <div x-show="selectedTime && selectedTime.is_late != '1'" class="bg-green-100 p-2 rounded-lg">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800">Arrival Status</h3>
                                <p class="text-sm text-gray-600">Punctuality check</p>
                            </div>
                        </div>
                        <div class="text-center">
                            <div x-show="selectedTime && selectedTime.is_late == '1'" class="text-4xl text-yellow-600 mb-3">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div x-show="selectedTime && selectedTime.is_late != '1'" class="text-4xl text-green-600 mb-3">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="text-lg font-bold mb-2" 
                                 :class="selectedTime && selectedTime.is_late == '1' ? 'text-yellow-700' : 'text-green-700'"
                                 x-text="selectedTime ? (selectedTime.is_late == '1' ? 'Late Arrival' : 'On Time Arrival') : 'Loading...'">
                            </div>
                            <div x-show="selectedTime && selectedTime.late_minutes > 0" 
                                 class="text-sm text-yellow-700 bg-yellow-100 px-3 py-1 rounded-full inline-block">
                                <i class="fas fa-clock mr-1"></i>
                                Late by <span x-text="selectedTime ? formatMinutes(selectedTime.late_minutes) : 'Loading...'"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Overtime Status Indicator -->
                    <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border border-purple-200 rounded-xl p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div x-show="selectedTime && selectedTime.overtime_minutes > 0" class="bg-purple-100 p-2 rounded-lg">
                                <i class="fas fa-bolt text-purple-600"></i>
                            </div>
                            <div x-show="selectedTime && selectedTime.overtime_minutes <= 0" class="bg-gray-100 p-2 rounded-lg">
                                <i class="fas fa-ban text-gray-600"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800">Overtime Status</h3>
                                <p class="text-sm text-gray-600">Extra hours worked</p>
                            </div>
                        </div>
                        <div class="text-center">
                            <div x-show="selectedTime && selectedTime.overtime_minutes > 0" class="text-4xl text-purple-600 mb-3">
                                <i class="fas fa-business-time"></i>
                            </div>
                            <div x-show="selectedTime && selectedTime.overtime_minutes <= 0" class="text-4xl text-gray-500 mb-3">
                                <i class="fas fa-ban"></i>
                            </div>
                            <div class="text-lg font-bold mb-2" 
                                 :class="selectedTime && selectedTime.overtime_minutes > 0 ? 'text-purple-700' : 'text-gray-700'"
                                 x-text="selectedTime ? (selectedTime.overtime_minutes > 0 ? 'Overtime Worked' : 'No Overtime') : 'Loading...'">
                            </div>
                            <div x-show="selectedTime && selectedTime.overtime_minutes > 0" 
                                 class="text-sm text-purple-700 bg-purple-100 px-3 py-1 rounded-full inline-block">
                                <i class="fas fa-bolt mr-1"></i>
                                <span x-text="selectedTime ? formatMinutes(selectedTime.overtime_minutes) : 'Loading...'"></span> beyond schedule
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="bg-gradient-to-r from-gray-50 to-gray-100 border border-gray-200 rounded-xl p-5">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="bg-blue-100 p-2 rounded-lg">
                            <i class="fas fa-info-circle text-blue-600"></i>
                        </div>
                        <h2 class="font-bold text-lg text-gray-800">Additional Information</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-white p-4 rounded-lg border border-gray-200">
                            <div class="flex items-center gap-3 mb-2">
                                <i class="fas fa-calendar-day text-gray-500"></i>
                                <span class="text-sm font-medium text-gray-700">Work Date</span>
                            </div>
                            <div class="text-lg text-gray-900" 
                                 x-text="selectedTime ? formatDateTime(selectedTime.time_in).split(' at ')[0] : 'Loading...'"></div>
                        </div>
                        <div class="bg-white p-4 rounded-lg border border-gray-200">
                            <div class="flex items-center gap-3 mb-2">
                                <i class="fas fa-archive text-gray-500"></i>
                                <span class="text-sm font-medium text-gray-700">Record Status</span>
                            </div>
                            <div class="text-lg font-medium" 
                                 :class="selectedTime ? (selectedTime.is_hidden === '1' ? 'text-red-600' : 'text-green-600') : 'text-gray-600'"
                                 x-text="selectedTime ? (selectedTime.is_hidden === '1' ? 'Archived' : 'Active') : 'Loading...'">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-gray-50 p-4 border-t border-gray-200">
            <div class="flex justify-end">
                <button @click="viewModal = false"
                        class="px-6 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium rounded-lg transition-colors duration-200">
                    Close Details
                </button>
            </div>
        </div>
    </div>
</div>

    </div>
    
    </div>
    <!-- Global Tooltip Container -->
    <div id="global-tooltip" 
        class="fixed z-[9999] pointer-events-none opacity-0 invisible transition-all duration-200 ease-out">
        <div class="relative">
            <div class="bg-gray-900 text-white text-sm rounded-lg px-3 py-2 shadow-2xl max-w-xs border border-gray-700">
                <div id="tooltip-content" class="whitespace-pre-line"></div>
            </div>
            <!-- Arrow - will be positioned dynamically -->
            <div id="tooltip-arrow" 
                class="absolute border-8 border-transparent"></div>
        </div>
    </div>

    <script>
        function createTempTable() {
            const originalTable = document.getElementById("traineeTable");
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

                        // Check if the cell is in the "Time / Date Created" column (index 7)
                        if (index === 7) {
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
    const filteredData = window.filteredList;

    if (!filteredData || filteredData.length === 0) {
        alert("No data available to export.");
        return;
    }

    // Prepare the data for export
    const dataForExport = filteredData.map(trainee => ({
        "Student ID": trainee.student_number || '',
        "Last Name": trainee.lastname || '',
        "First Name": trainee.firstname || '',
        "Time In": trainee.time_in ? formatExcelDateTime(trainee.time_in) : 'N/A',
        "Time Out": trainee.time_out ? formatExcelDateTime(trainee.time_out) : 'N/A',
        "Status": getStatusForExport(trainee),
        "Late Minutes": trainee.late_minutes || 0,
        "Overtime Minutes": trainee.overtime_minutes || 0,
        "Work Time": trainee.hours ? formatHoursForExport(trainee.hours) : 'N/A'
    }));

    // Create worksheet
    const worksheet = XLSX.utils.json_to_sheet(dataForExport);
    
    // Create workbook
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, "Trainee Time Records");

    // Set column widths
    worksheet["!cols"] = [
        { wch: 15 }, // Student ID
        { wch: 20 }, // Last Name
        { wch: 20 }, // First Name
        { wch: 25 }, // Time In
        { wch: 25 }, // Time Out
        { wch: 15 }, // Status
        { wch: 12 }, // Late Minutes
        { wch: 15 }, // Overtime Minutes
        { wch: 15 }  // Work Time
    ];

    // Export the file
    XLSX.writeFile(workbook, "Trainee_Time_Records.xlsx");
}

// Helper function to get status for export
function getStatusForExport(time) {
    if (time.is_late == '1' && time.late_minutes > 0) {
        return `Late (${formatMinutesForExport(time.late_minutes)})`;
    }
    if (time.overtime_minutes > 0) {
        return `Overtime (${formatMinutesForExport(time.overtime_minutes)})`;
    }
    if (time.is_ontime == '1') {
        return 'On Time';
    }
    return 'Recorded';
}

// Helper function to format minutes for export
function formatMinutesForExport(minutes) {
    if (!minutes || minutes === 0) return '0m';
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0) {
        return `${hours}h ${mins}m`;
    }
    return `${mins}m`;
}
    </script>

    <script>
// Global Tooltip Manager - UPDATED for table boundary handling
const GlobalTooltip = {
    tooltip: null,
    arrow: null,
    content: null,
    isShowing: false,
    hideTimeout: null,
    lastElement: null,
    lastPosition: 'top',
    
    init() {
        this.tooltip = document.getElementById('global-tooltip');
        this.arrow = document.getElementById('tooltip-arrow');
        this.content = document.getElementById('tooltip-content');
        
        if (!this.tooltip || !this.arrow || !this.content) {
            console.error('Global tooltip elements not found');
            return;
        }
        
        this.tooltip.style.pointerEvents = 'none';
    },
    
    show(element, content, options = {}) {
        if (this.hideTimeout) {
            clearTimeout(this.hideTimeout);
            this.hideTimeout = null;
        }
        
        this.content.innerHTML = content;
        this.isShowing = true;
        this.lastElement = element;
        
        // Default options
        const defaults = {
            position: 'top',
            delay: 0,
            maxWidth: '300px',
            bgColor: 'bg-gray-900',
            textColor: 'text-white',
            arrowColor: 'border-gray-900',
            showArrow: true,
            autoAdjust: true,
            offset: 10,
            arrowOffset: 8,
            container: null // Optional: specific container to stay within
        };
        
        const config = { ...defaults, ...options };
        
        // Set colors
        const tooltipInner = this.tooltip.querySelector('.bg-gray-900');
        if (tooltipInner) {
            tooltipInner.className = `${config.bgColor} ${config.textColor} text-sm rounded-lg px-3 py-2 shadow-2xl max-w-xs border border-gray-700`;
        }
        this.arrow.className = `absolute border-8 border-transparent ${config.arrowColor}`;
        
        // Set max width
        const maxWidthEl = this.tooltip.querySelector('.max-w-xs');
        if (maxWidthEl) {
            maxWidthEl.style.maxWidth = config.maxWidth;
        }
        
        // Show tooltip
        this.tooltip.classList.remove('opacity-0', 'invisible');
        this.tooltip.classList.add('opacity-100', 'visible');
        
        // Position tooltip with auto-adjustment
        this.positionTooltip(element, config);
        
        // Hide arrow if disabled
        if (!config.showArrow) {
            this.arrow.classList.add('hidden');
        } else {
            this.arrow.classList.remove('hidden');
        }
    },
    
    positionTooltip(element, config) {
        if (!element || !this.tooltip) return;
        
        const rect = element.getBoundingClientRect();
        const tooltipRect = this.tooltip.getBoundingClientRect();
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;
        
        // Find the table container (closest parent with overflow or specific class)
        let container = config.container || this.findTableContainer(element);
        let containerRect = container ? container.getBoundingClientRect() : {
            top: 0,
            bottom: window.innerHeight,
            left: 0,
            right: window.innerWidth,
            width: window.innerWidth,
            height: window.innerHeight
        };
        
        // Calculate positions for all sides
        const positions = {
            top: {
                top: rect.top + scrollTop - tooltipRect.height - config.offset,
                left: rect.left + scrollLeft + (rect.width / 2) - (tooltipRect.width / 2),
                arrow: {
                    top: '100%',
                    left: '50%',
                    transform: 'translateX(-50%)',
                    borderStyle: 'border-top-color: inherit; border-bottom-color: transparent;'
                },
                checkBoundary: (pos) => this.checkContainerBoundary(pos, containerRect, tooltipRect, 'top')
            },
            bottom: {
                top: rect.bottom + scrollTop + config.offset,
                left: rect.left + scrollLeft + (rect.width / 2) - (tooltipRect.width / 2),
                arrow: {
                    top: '-8px',
                    left: '50%',
                    transform: 'translateX(-50%)',
                    borderStyle: 'border-top-color: transparent; border-bottom-color: inherit;'
                },
                checkBoundary: (pos) => this.checkContainerBoundary(pos, containerRect, tooltipRect, 'bottom')
            },
            left: {
                top: rect.top + scrollTop + (rect.height / 2) - (tooltipRect.height / 2),
                left: rect.left + scrollLeft - tooltipRect.width - config.offset,
                arrow: {
                    top: '50%',
                    right: '-8px',
                    left: 'auto',
                    transform: 'translateY(-50%)',
                    borderStyle: 'border-left-color: inherit; border-right-color: transparent;'
                },
                checkBoundary: (pos) => this.checkContainerBoundary(pos, containerRect, tooltipRect, 'left')
            },
            right: {
                top: rect.top + scrollTop + (rect.height / 2) - (tooltipRect.height / 2),
                left: rect.right + scrollLeft + config.offset,
                arrow: {
                    top: '50%',
                    left: '-8px',
                    transform: 'translateY(-50%)',
                    borderStyle: 'border-left-color: transparent; border-right-color: inherit;'
                },
                checkBoundary: (pos) => this.checkContainerBoundary(pos, containerRect, tooltipRect, 'right')
            }
        };
        
        // Check if we need to auto-adjust
        let finalPosition = config.position;
        
        if (config.autoAdjust) {
            finalPosition = this.getBestPosition(rect, tooltipRect, config.position, containerRect);
        }
        
        this.lastPosition = finalPosition;
        
        // Get position data
        const posData = positions[finalPosition];
        let top = posData.top;
        let left = posData.left;
        
        // Apply arrow positioning
        Object.keys(posData.arrow).forEach(key => {
            if (key === 'borderStyle') {
                this.arrow.style.cssText += posData.arrow[key];
            } else {
                this.arrow.style[key] = posData.arrow[key];
            }
        });
        
        // Adjust to stay within container bounds
        const adjusted = this.adjustForContainer(top, left, tooltipRect, containerRect);
        top = adjusted.top;
        left = adjusted.left;
        
        // Final position setting
        this.tooltip.style.top = `${top}px`;
        this.tooltip.style.left = `${left}px`;
        
        // Add a class for the current position
        this.tooltip.classList.remove('tt-top', 'tt-bottom', 'tt-left', 'tt-right');
        this.tooltip.classList.add(`tt-${finalPosition}`);
    },
    
    // Find the table container
    findTableContainer(element) {
        // Look for common table container classes
        let current = element;
        while (current && current !== document.body) {
            // Check for overflow or table wrapper classes
            const style = window.getComputedStyle(current);
            const isOverflow = style.overflow === 'auto' || style.overflow === 'scroll' || style.overflow === 'hidden';
            const hasTableClass = current.classList && (
                current.classList.contains('rounded-md') || 
                current.classList.contains('overflow-x-scroll') ||
                current.classList.contains('md:overflow-x-hidden') ||
                current.classList.contains('shadow-tableShadow')
            );
            
            if (isOverflow || hasTableClass) {
                return current;
            }
            current = current.parentElement;
        }
        return null;
    },
    
    checkContainerBoundary(position, containerRect, tooltipRect, direction) {
        let fits = true;
        
        switch(direction) {
            case 'top':
                fits = position.top >= containerRect.top;
                break;
            case 'bottom':
                fits = position.top + tooltipRect.height <= containerRect.bottom;
                break;
            case 'left':
                fits = position.left >= containerRect.left;
                break;
            case 'right':
                fits = position.left + tooltipRect.width <= containerRect.right;
                break;
        }
        
        return fits;
    },
    
    adjustForContainer(top, left, tooltipRect, containerRect) {
        // Adjust horizontal position
        if (left < containerRect.left) {
            left = containerRect.left + 5;
        } else if (left + tooltipRect.width > containerRect.right) {
            left = containerRect.right - tooltipRect.width - 5;
        }
        
        // Adjust vertical position
        if (top < containerRect.top) {
            top = containerRect.top + 5;
        } else if (top + tooltipRect.height > containerRect.bottom) {
            top = containerRect.bottom - tooltipRect.height - 5;
        }
        
        return { top, left };
    },
    
    getBestPosition(elementRect, tooltipRect, preferredPosition, containerRect) {
        const offset = 10;
        
        // Check available space for each position within container
        const spaceAvailable = {
            top: elementRect.top - containerRect.top >= tooltipRect.height + offset,
            bottom: containerRect.bottom - elementRect.bottom >= tooltipRect.height + offset,
            left: elementRect.left - containerRect.left >= tooltipRect.width + offset,
            right: containerRect.right - elementRect.right >= tooltipRect.width + offset
        };
        
        // If preferred position has space, use it
        if (spaceAvailable[preferredPosition]) {
            return preferredPosition;
        }
        
        // Find best alternative position
        const positionPriority = [preferredPosition];
        
        // Add opposite positions as alternatives
        if (preferredPosition === 'top') positionPriority.push('bottom', 'right', 'left');
        else if (preferredPosition === 'bottom') positionPriority.push('top', 'right', 'left');
        else if (preferredPosition === 'left') positionPriority.push('right', 'bottom', 'top');
        else if (preferredPosition === 'right') positionPriority.push('left', 'bottom', 'top');
        
        // Find first available position
        for (const position of positionPriority) {
            if (spaceAvailable[position]) {
                return position;
            }
        }
        
        // If no position has perfect space, choose the one with most space
        let bestPosition = preferredPosition;
        let maxSpace = -1;
        
        Object.keys(spaceAvailable).forEach(position => {
            let space = 0;
            switch(position) {
                case 'top': space = elementRect.top - containerRect.top; break;
                case 'bottom': space = containerRect.bottom - elementRect.bottom; break;
                case 'left': space = elementRect.left - containerRect.left; break;
                case 'right': space = containerRect.right - elementRect.right; break;
            }
            
            if (space > maxSpace) {
                maxSpace = space;
                bestPosition = position;
            }
        });
        
        return bestPosition;
    },
    
    hide(delay = 0) {
        if (delay > 0) {
            this.hideTimeout = setTimeout(() => {
                this.hideImmediately();
            }, delay);
        } else {
            this.hideImmediately();
        }
    },
    
    hideImmediately() {
        if (this.tooltip) {
            this.tooltip.classList.remove('opacity-100', 'visible');
            this.tooltip.classList.add('opacity-0', 'invisible');
        }
        this.isShowing = false;
    },
    
    update() {
        if (this.isShowing && this.lastElement) {
            // Recalculate position on scroll/resize
            const rect = this.lastElement.getBoundingClientRect();
            const tooltipRect = this.tooltip.getBoundingClientRect();
            const container = this.findTableContainer(this.lastElement);
            const containerRect = container ? container.getBoundingClientRect() : {
                top: 0,
                bottom: window.innerHeight,
                left: 0,
                right: window.innerWidth
            };
            
            const bestPosition = this.getBestPosition(rect, tooltipRect, this.lastPosition, containerRect);
            
            this.positionTooltip(this.lastElement, {
                position: bestPosition,
                autoAdjust: true,
                offset: 10,
                arrowOffset: 8,
                container: container
            });
        }
    }
};

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', () => {
    GlobalTooltip.init();
    
    // Update tooltip position on scroll and resize
    let scrollTimeout;
    window.addEventListener('scroll', () => {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => GlobalTooltip.update(), 50);
    });
    
    let resizeTimeout;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => GlobalTooltip.update(), 100);
    });
});

// Make GlobalTooltip available globally
window.GlobalTooltip = GlobalTooltip;
</script>
</body>

</html>