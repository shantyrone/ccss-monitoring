<?php
session_start();

// Redirect to login if session does not exist
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

// Fetch user details from session
$user_id = $_SESSION['user_id'];
$role = htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8');
$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Information</title>
    <?php include "styles/styles.php"; ?>
</head>

<body x-data="traineeMonitor()" x-init="init()" x-cloak>

    <div class="w-full h-screen bg-ccssGreen px-10 flex flex-col bg-cover bg-center bg-no-repeat relative" x-cloak
         style="background-image: url('images/TANYANKEE-1.JPEG');">
        
        <!-- Optional overlay to darken background for better readability -->
        <div class="absolute inset-0 bg-black/40 z-0">
            <div>
                <input type="text"
                    class="pl-2 border-2 shadow-inputShadow outline-none ml-10 opacity-0"
                    name="trainee_id"
                    id="trainee_id"
                    placeholder="Trainee ID"
                    x-model="trainee_id"
                    maxlength="10"
                    x-on:input.debounce.500ms="if (trainee_id.length === 10) getTraineeDetails()">
            </div>

            <div class="relative w-full h-28 z-10">
                <!-- Left corner image -->
                <img src="images/CCSS.png" alt="CCSS Logo" 
                     class="w-36 absolute left-40 top-1/2 transform -translate-y-1/2">
                
                <!-- Center text -->
                <div class="absolute left-1/2 top-1/3 transform -translate-x-1/2 -translate-y-1/2 text-center space-y-2">
                    <span class="text-white font-bold text-2xl block">TECHNICAL ROOM</span>
                    <span class="text-white font-bold text-4xl block">COMPUTERIZED TIME IN TIME OUT SYSTEM</span>
                </div>
                
                <!-- Right corner image -->
                <img src="images/UE.png" alt="UE Logo" 
                     class="w-28 absolute right-40 top-1/2 transform -translate-y-1/2">
            </div>

            <!-- Main Content Container - Perfectly centered -->
            <div class="absolute inset-0 flex items-center justify-center">
                <!-- Flex container for profile and status - centered both horizontally and vertically -->
                <div class="flex items-center justify-center gap-8 transition-all duration-1000 ease-out"
                     :style="trainee.student_number ? 'transform: translateX(-180px);' : 'transform: translateX(0);'">
                    
                    <!-- Profile Image Section (stays vertically centered) -->
                    <div class="flex flex-col items-center justify-center z-10 transition-all duration-1000 ease-out">
                        <div class="flex flex-col items-center justify-center shadow-loginShadow w-96 bg-gray-100 overflow-hidden rounded-xl">
                            <img :src="trainee.profile ? trainee.profile : 'images/images.png'" 
                                 alt="Profile Picture" 
                                 class="h-96 w-96 object-cover">
                        </div>
                    </div>
                    
                    <!-- Status Information Section - Initially at center, then moves to right -->
<div x-show="trainee.student_number" 
     x-cloak
     x-transition:enter="transition-all duration-1000 ease-out"
     x-transition:enter-start="opacity-0 translate-x-0"
     x-transition:enter-end="opacity-100 translate-x-0"
     class="flex flex-col items-center justify-center text-white font-bold text-lg space-y-1 z-10 w-96 h-full">
    
    <!-- Content container with proper spacing -->
    <div class="w-full">
        <div class="text-center mb-2">
            <span x-text="trainee.student_number" class="text-2xl block"></span>
            <span x-text="fullName" class="text-2xl block mt-1"></span>
        </div>
        
        <!-- Main Status Badge -->
        <div x-show="trainee.current_status" 
             :class="getStatusColor(trainee.current_status)" 
             class="text-3xl mt-4 font-bold animate-pulse px-6 py-3 rounded-lg bg-black/30 backdrop-blur-sm w-full text-center"
             x-transition:enter="transition ease-out duration-500"
             x-transition:enter-start="opacity-0 transform scale-90"
             x-transition:enter-end="opacity-100 transform scale-100">
            <span x-text="trainee.current_status"></span>
        </div>
        
        <!-- Detailed Status Info -->
        <div x-show="trainee.status_details" 
             class="text-lg text-gray-200 mt-3 bg-black/20 px-4 py-2 rounded-full w-full text-center"
             x-text="trainee.status_details">
        </div>
        
        <!-- Late Details - Only show when active and late -->
        <div x-show="trainee.active_session && trainee.active_session.is_late == 1 && trainee.current_status !== 'Timed Out'" 
             class="text-base text-yellow-300 mt-3 flex items-center justify-center gap-2 bg-yellow-900/30 px-4 py-2 rounded-full w-full">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
            </svg>
            <span>Late by: <span x-text="formatMinutes(trainee.active_session.late_minutes)"></span></span>
        </div>
        
        <!-- Overtime Details - Only show when active and overtime -->
        <div x-show="trainee.active_session && trainee.active_session.overtime_minutes > 0 && trainee.current_status !== 'Timed Out'" 
             class="text-base text-purple-300 mt-3 flex items-center justify-center gap-2 bg-purple-900/30 px-4 py-2 rounded-full w-full">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path>
            </svg>
            <span>Overtime: <span x-text="formatMinutes(trainee.active_session.overtime_minutes)"></span></span>
        </div>
        
        <!-- Lunch Break Status -->
        <div x-show="trainee.current_status === 'On Break'" 
             class="text-base text-blue-300 mt-3 flex items-center justify-center gap-2 bg-blue-900/30 px-4 py-2 rounded-full w-full">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm0 2h12v2H4V5zm12 8v2H4v-2h12zm0-4v2H4V9h12z" clip-rule="evenodd"></path>
            </svg>
            <span>Lunch Break in progress</span>
            <span x-show="trainee.lunch_break_duration" 
                  x-text="'(' + formatMinutes(trainee.lunch_break_duration) + ')'"></span>
        </div>

        <!-- Today's Summary Section -->
        <div class="w-full mt-6 space-y-3">
            <!-- Active Session Time In - Only show when really active -->
            <div x-show="trainee.active_session && trainee.current_status !== 'Timed Out' && trainee.current_status !== 'Ready'" 
                 class="text-base text-gray-300 flex items-center justify-center gap-2 bg-black/30 px-4 py-2 rounded-full w-full">
                <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                </svg>
                <span>Clocked in: <span x-text="formatTime(trainee.active_session.time_in)"></span></span>
            </div>

            <!-- Show "No active session" message when appropriate -->
            <div x-show="!trainee.active_session && trainee.student_number && trainee.current_status === 'Ready'" 
                 class="text-base text-gray-400 flex items-center justify-center gap-2 bg-black/20 px-4 py-2 rounded-full w-full">
                <svg class="w-5 h-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                </svg>
                <span>Not clocked in yet</span>
            </div>

            <!-- Today's Hours Summary Card -->
            <div x-show="trainee.today_summary && (trainee.today_summary.hours > 0 || trainee.today_summary.late_minutes > 0 || trainee.today_summary.overtime_minutes > 0)" 
                 class="bg-black/40 backdrop-blur-sm rounded-xl p-4 w-full">
                <div class="text-gray-400 text-xs uppercase tracking-wider mb-3 text-center">Today's Summary</div>
                
                <div class="grid grid-cols-3 gap-3 text-center">
                    <!-- Hours Worked -->
                    <div class="bg-green-900/30 rounded-lg p-3">
                        <div class="text-xs text-gray-400 mb-1">Hours</div>
                        <div class="text-xl font-bold text-green-400" x-text="formatHours(trainee.today_summary.hours)"></div>
                    </div>
                    
                    <!-- Late Minutes -->
                    <div x-show="trainee.today_summary.late_minutes > 0" 
                         class="bg-yellow-900/30 rounded-lg p-3">
                        <div class="text-xs text-gray-400 mb-1">Late</div>
                        <div class="text-xl font-bold text-yellow-400" x-text="formatMinutes(trainee.today_summary.late_minutes)"></div>
                    </div>
                    <div x-show="!trainee.today_summary.late_minutes || trainee.today_summary.late_minutes === 0" 
                         class="bg-gray-800/50 rounded-lg p-3">
                        <div class="text-xs text-gray-400 mb-1">Late</div>
                        <div class="text-xl font-bold text-gray-500">0m</div>
                    </div>
                    
                    <!-- Overtime Minutes -->
                    <div x-show="trainee.today_summary.overtime_minutes > 0" 
                         class="bg-purple-900/30 rounded-lg p-3">
                        <div class="text-xs text-gray-400 mb-1">OT</div>
                        <div class="text-xl font-bold text-purple-400" x-text="formatMinutes(trainee.today_summary.overtime_minutes)"></div>
                    </div>
                    <div x-show="!trainee.today_summary.overtime_minutes || trainee.today_summary.overtime_minutes === 0" 
                         class="bg-gray-800/50 rounded-lg p-3">
                        <div class="text-xs text-gray-400 mb-1">OT</div>
                        <div class="text-xl font-bold text-gray-500">0m</div>
                    </div>
                </div>
            </div>

            <!-- Overall Progress -->
            <div x-show="trainee.set_hours > 0" 
                 class="bg-black/30 backdrop-blur-sm rounded-xl p-4 w-full">
                <div class="flex justify-between text-xs text-gray-400 mb-2">
                    <span>Overall Progress</span>
                    <span x-text="formatHours(trainee.total_hours) + ' / ' + formatHours(trainee.set_hours)"></span>
                </div>
                <div class="w-full bg-gray-700 rounded-full h-2.5">
                    <div class="bg-green-500 h-2.5 rounded-full transition-all duration-500"
                         :style="'width: ' + Math.min(100, (trainee.total_hours / trainee.set_hours * 100)) + '%'"></div>
                </div>
            </div>

            <!-- Last Session Info (if no active session but had session today) -->
            <div x-show="!trainee.active_session && trainee.today_summary && trainee.today_summary.time_out" 
                 class="bg-black/30 backdrop-blur-sm rounded-xl p-4 w-full">
                <div class="flex items-center justify-center gap-2 text-gray-300">
                    <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Last session ended at <span x-text="formatTime(trainee.today_summary.time_out)"></span></span>
                </div>
            </div>
        </div>

        <!-- Last Action Message -->
        <div x-show="trainee.last_action" 
             x-transition.duration.500ms
             class="mt-4 text-sm animate-pulse px-4 py-2 rounded-full w-full text-center"
             :class="trainee.last_action === 'time_in' ? 'bg-green-900/50 text-green-400' : 'bg-yellow-900/50 text-yellow-400'">
            <div class="flex items-center justify-center gap-2">
                <svg x-show="trainee.last_action === 'time_in'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <svg x-show="trainee.last_action === 'time_out'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                </svg>
                <span x-text="trainee.last_action === 'time_in' ? 'Time In Recorded' : 'Time Out Recorded'"></span>
                <span x-show="trainee.last_time" class="text-xs opacity-75" x-text="formatTime(trainee.last_time)"></span>
            </div>
        </div>
    </div>
</div>
                </div>
            </div>
        </div>

        <!-- Date and Time - Fixed at bottom left of screen -->
        <div class="absolute bottom-8 left-8 font-bold text-md text-dashColor text-left z-20" 
             x-data="{ 
                displayDate: '', 
                displayTime: '' 
             }" 
             x-init="
                const updateDateTime = () => {
                    const now = new Date();
                    const optionsDate = { timeZone: 'Asia/Manila', year: 'numeric', month: 'long', day: 'numeric' };
                    const optionsTime = { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true };
                    
                    displayDate = now.toLocaleString('en-US', optionsDate).toUpperCase();
                    displayTime = now.toLocaleString('en-US', optionsTime).toUpperCase();
                };
                updateDateTime();
                setInterval(updateDateTime, 1000);
             ">
            <div><span class="text-white text-3xl" x-text="displayDate"></span></div>
            <div><span class="text-white text-3xl" x-text="displayTime"></span></div>
        </div>

        <!-- Error Modal -->
        <div x-show="showError" 
             class="fixed inset-0 bg-gray-500 bg-opacity-50 flex items-center justify-center z-50 backdrop-blur-md" 
             x-cloak>
            <div class="bg-white p-5 rounded-lg shadow-xl text-center">
                <p class="text-xl font-semibold text-red-600" x-text="errorMessage"></p>
            </div>
        </div>

        <!-- Cooldown Message -->
        <div x-show="showCooldownMessage" 
             x-transition.duration.300ms
             class="fixed bottom-10 left-1/2 transform -translate-x-1/2 bg-red-600 text-white px-5 py-3 rounded-lg shadow-lg z-50 text-lg font-semibold"
             x-cloak>
            You already tapped! Try again in <span x-text="cooldownSecondsLeft"></span>s.
        </div>

    </div>

    <script>
        function traineeMonitor() {
            return {
                // Properties
                trainee_id: '',
                showError: false,
                errorMessage: '',
                cooldownMap: {},
                cooldownInterval: null,
                showCooldownMessage: false,
                cooldownSecondsLeft: 0,
                cooldownTraineeId: '',
                statusUpdateInterval: null,
                serverTime: null,
                serverTimeOffset: 0,
                

                // Trainee object with all properties initialized
                trainee: {
                    student_number: '',
                    lastname: '',
                    firstname: '',
                    profile: '',
                    status: '',
                    total_hours: 0,
                    set_hours: 0,
                    current_status: '',
                    status_details: '',
                    time_in: '07:30:00',
                    time_out: '17:00:00',
                    lunch_start: '12:00:00',
                    lunch_end: '13:00:00',
                    allow_overtime: 0,
                    active_session: null,
                    today_summary: null,
                    last_action: null,
                    last_time: null,
                    last_hours: null
                },

                formatMinutes(minutes) {
    if (!minutes || minutes === 0) return '0m';
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0) {
        return `${hours}h ${mins}m`;
    }
    return `${mins}m`;
},

                // Computed property for full name
                get fullName() {
                    return [this.trainee.firstname, this.trainee.lastname]
                        .filter(Boolean)
                        .join(' ')
                        .toUpperCase();
                },

                handleTimeIn() {
    if (!this.trainee.student_number) return;
    
    fetch('process-time.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'time_in',
            trainee_id: this.trainee.student_number
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Refresh trainee details to show updated status
            this.getTraineeDetails(this.trainee.student_number);
        } else {
            this.errorMessage = data.error || 'Error processing time in';
            this.showError = true;
            setTimeout(() => this.showError = false, 3000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        this.errorMessage = 'Network error occurred';
        this.showError = true;
        setTimeout(() => this.showError = false, 3000);
    });
},

// Handle Time Out
handleTimeOut() {
    if (!this.trainee.student_number) return;
    
    fetch('process-time.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'time_out',
            trainee_id: this.trainee.student_number
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Refresh trainee details to show updated status
            this.getTraineeDetails(this.trainee.student_number);
        } else {
            this.errorMessage = data.error || 'Error processing time out';
            this.showError = true;
            setTimeout(() => this.showError = false, 3000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        this.errorMessage = 'Network error occurred';
        this.showError = true;
        setTimeout(() => this.showError = false, 3000);
    });
},

                // Initialize
                init() {
                    // Fetch server time on initialization
                    this.fetchServerTime();
                    // Refresh server time every minute
                    setInterval(() => this.fetchServerTime(), 60000);
                    
                    // Focus on input field
                    this.$nextTick(() => {
                        document.getElementById('trainee_id').focus();
                    });
                    
                    // Reset trainee data after 10 seconds
                    setInterval(() => {
                        if (this.trainee.student_number) {
                            this.resetTraineeData();
                        }
                    }, 10000);
                    
                    // Keep focus on input
                    document.addEventListener('click', () => {
                        this.$nextTick(() => {
                            document.getElementById('trainee_id').focus();
                        });
                    });
                },

                // Fetch server time from PHP
                fetchServerTime() {
                    fetch('get-table-data.php?get_data=server_time')
                        .then(response => response.json())
                        .then(data => {
                            if (data.server_time) {
                                const serverTime = new Date(data.server_time);
                                const clientTime = new Date();
                                this.serverTime = serverTime;
                                this.serverTimeOffset = serverTime.getTime() - clientTime.getTime();
                                console.log('Server time fetched:', serverTime.toLocaleString());
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching server time:', error);
                            this.serverTime = new Date();
                            this.serverTimeOffset = 0;
                        });
                },

                // Get current time adjusted with server offset
                getCurrentServerTime() {
                    if (this.serverTime && this.serverTimeOffset !== 0) {
                        const now = new Date();
                        return new Date(now.getTime() + this.serverTimeOffset);
                    }
                    return new Date();
                },

                // Format hours
                formatHours(decimalHours, showMinutes = true) {
                    if (decimalHours === null || decimalHours === undefined || isNaN(decimalHours)) return '0 hrs';
                    
                    const hours = Math.floor(decimalHours);
                    const minutes = showMinutes ? Math.round((decimalHours % 1) * 60) : 0;
                    
                    let result = '';
                    
                    if (hours > 0) {
                        result += hours === 1 ? `${hours} hr` : `${hours} hrs`;
                    }
                    
                    if (showMinutes && minutes > 0) {
                        if (hours > 0) result += ' and ';
                        result += minutes === 1 ? `${minutes} min` : `${minutes} mins`;
                    }
                    
                    return result || (showMinutes ? '0 mins' : '0 hr');
                },

                // Format minutes
                formatMinutes(minutes) {
                    if (!minutes || minutes === 0) return '0m';
                    const hours = Math.floor(minutes / 60);
                    const mins = minutes % 60;
                    if (hours > 0) {
                        return `${hours}h ${mins}m`;
                    }
                    return `${mins}m`;
                },

                // Format time
                formatTime(datetime) {
                    if (!datetime) return 'N/A';
                    const date = new Date(datetime);
                    if (isNaN(date.getTime())) return 'N/A';
                    return date.toLocaleTimeString('en-US', { 
                        hour: '2-digit', 
                        minute: '2-digit', 
                        hour12: true 
                    });
                },

                
                // Get status color classes
                getStatusColor(status) {
                    const colors = {
                        'Timed In': 'text-green-500',
                        'On Time': 'text-green-500',
                        'Late': 'text-yellow-500',
                        'On Break': 'text-blue-500',
                        'Timed Out': 'text-gray-500',
                        'Overtime': 'text-purple-500',
                        'Ready': 'text-green-400',
                        'Scheduled': 'text-blue-400',
                        'Working': 'text-blue-400',
                        'Complete': 'text-green-600',
                        'Evaluating': 'text-orange-500',
                        'Passed': 'text-green-600',
                        'Failed': 'text-red-600',
                        'On Going': 'text-yellow-400'
                    };
                    return colors[status] || 'text-white';
                },

                // Get trainee details with accurate database-based status
getTraineeDetails() {
    if (this.trainee_id.length !== 10) return;

    const scanned_id = this.trainee_id;
    this.trainee_id = '';
    
    this.$nextTick(() => {
        document.getElementById('trainee_id').focus();
    });

    const now = Date.now();
    const cooldown = this.cooldownMap[scanned_id];

    if (cooldown && now < cooldown) {
        this.cooldownSecondsLeft = Math.ceil((cooldown - now) / 1000);
        this.cooldownTraineeId = scanned_id;
        this.showCooldownMessage = true;
        setTimeout(() => this.showCooldownMessage = false, 3000);
        return;
    }

    this.cooldownMap[scanned_id] = now + 30000;
    this.startCooldownTimer();

    // Show loading state
    this.trainee = {
        student_number: 'LOADING...',
        lastname: '',
        firstname: '',
        profile: '',
        status: '',
        total_hours: 0,
        set_hours: 0,
        current_status: 'Loading',
        status_details: 'Processing...',
        time_in: '07:30:00',
        time_out: '17:00:00',
        lunch_start: '12:00:00',
        lunch_end: '13:00:00',
        allow_overtime: 0,
        active_session: null,
        today_summary: null,
        last_action: null,
        last_time: null,
        last_hours: null,
    };

    fetch(`get-table-data.php?get_data=trainee_details&trainee_id=${scanned_id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                this.resetTraineeData();
                this.errorMessage = data.error;
                this.showError = true;
                setTimeout(() => {
                    this.showError = false;
                    this.errorMessage = '';
                }, 3000);
            } else {
                // Set trainee data with all fields including schedule
                this.trainee = {
                    student_number: data.student_number || '',
                    lastname: data.lastname || '',
                    firstname: data.firstname || '',
                    profile: data.profile || 'images/images.png',
                    status: data.status || '',
                    total_hours: parseFloat(data.total_hours) || 0,
                    set_hours: parseFloat(data.set_hours) || 0,
                    time_in: data.time_in || '07:30:00',
                    time_out: data.time_out || '17:00:00',
                    lunch_start: data.lunch_start || '12:00:00',
                    lunch_end: data.lunch_end || '13:00:00',
                    allow_overtime: parseInt(data.allow_overtime) || 0,
                    last_action: data.action || null,
                    last_time: data.time_record ? (data.action === 'time_in' ? data.time_record.time_in : data.time_record.time_out) : null,
                    last_hours: data.time_record ? data.time_record.hours : null,
                    active_session: data.active_session || null,
                    today_summary: data.today_summary || {
                        time_in: null,
                        time_out: null,
                        hours: 0,
                        late_minutes: 0,
                        overtime_minutes: 0,
                        has_active_session: false
                    },
                    current_status: data.current_status || 'On Going',
                    status_details: data.status_details || ''
                };
                
                // Log success for debugging
                console.log('Time record processed:', data.action, data.time_record);
                
                // Auto-clear after 8 seconds
                setTimeout(() => {
                    this.resetTraineeData();
                }, 8000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this.resetTraineeData();
            this.errorMessage = 'Network error occurred. Please try again.';
            this.showError = true;
            setTimeout(() => {
                this.showError = false;
                this.errorMessage = '';
            }, 3000);
        });
},

                // Reset trainee data
                resetTraineeData() {
                    this.trainee = {
                        student_number: '',
                        lastname: '',
                        firstname: '',
                        profile: '',
                        status: '',
                        total_hours: 0,
                        set_hours: 0,
                        current_status: '',
                        status_details: '',
                        time_in: '07:30:00',
                        time_out: '17:00:00',
                        lunch_start: '12:00:00',
                        lunch_end: '13:00:00',
                        allow_overtime: 0,
                        active_session: null,
                        today_summary: null,
                        last_action: null,
                        last_time: null,
                        last_hours: null
                    };
                    
                    // Clear status update interval
                    if (this.statusUpdateInterval) {
                        clearInterval(this.statusUpdateInterval);
                        this.statusUpdateInterval = null;
                    }
                },

                // Start cooldown timer
                startCooldownTimer() {
                    if (this.cooldownInterval) return;

                    this.cooldownInterval = setInterval(() => {
                        const now = Date.now();
                        if (this.cooldownTraineeId && this.cooldownMap[this.cooldownTraineeId]) {
                            const remaining = this.cooldownMap[this.cooldownTraineeId] - now;
                            this.cooldownSecondsLeft = Math.max(Math.ceil(remaining / 1000), 0);
                            if (remaining <= 0) {
                                clearInterval(this.cooldownInterval);
                                this.cooldownInterval = null;
                                this.cooldownTraineeId = '';
                                this.cooldownSecondsLeft = 0;
                            }
                        }
                    }, 1000);
                }
            }
        }
    </script>
    

</body>
</html>