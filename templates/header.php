<?php
date_default_timezone_set('Asia/Manila');
$manilaTime = new DateTime('now', new DateTimeZone('Asia/Manila'));
$manilaTimestamp = $manilaTime->getTimestamp() * 1000;
$initialDate = $manilaTime->format('F j, Y');
$initialTime = $manilaTime->format('h:i:s A');
?>

<div class="flex items-center h-20 w-full shadow-md px-4 justify-between">
    <div>
        <span class="font-bold text-xl text-ccssGreen">CCSS TECHNICAL ROOM SYSTEM</span>
    </div>
    
    <!-- Manila time with Alpine.js -->
    <div 
        class="font-bold text-xl text-ccssGreen"
        x-data="{
            currentTime: '<?php echo $initialTime; ?>',
            currentDate: '<?php echo $initialDate; ?>',
            serverTimestamp: <?php echo $manilaTimestamp; ?>,
            
            updateDateTime() {
                // Calculate elapsed time since page load
                const now = Date.now();
                const elapsed = now - this.serverTimestamp;
                const manilaTime = new Date(this.serverTimestamp + elapsed);
                
                // Format time (12-hour)
                let hours = manilaTime.getHours();
                const minutes = manilaTime.getMinutes().toString().padStart(2, '0');
                const seconds = manilaTime.getSeconds().toString().padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12;
                
                this.currentTime = `${hours}:${minutes}:${seconds} ${ampm}`;
                
                // Only update date if it changed (once per day)
                const currentDateStr = manilaTime.toDateString();
                if (currentDateStr !== new Date(this.serverTimestamp).toDateString()) {
                    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                                       'July', 'August', 'September', 'October', 'November', 'December'];
                    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    
                    this.currentDate = `${dayNames[manilaTime.getDay()]}, ${monthNames[manilaTime.getMonth()]} ${manilaTime.getDate()}, ${manilaTime.getFullYear()}`;
                }
            }
        }"
        x-init="
            updateDateTime();
            setInterval(() => {
                updateDateTime();
            }, 1000);
        ">
        <div class="flex flex-col items-end">
            <span x-text="currentDate" class="text-lg"></span>
            <span x-text="currentTime" class="text-2xl"></span>
        </div>
    </div>
</div>