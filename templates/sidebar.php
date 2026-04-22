<!-- sidebar -->
<div class="fixed top-0 left-0 h-screen shadow-2xl text-white bg-gradient-to-b from-ccssGreen via-ccssGreen/95 to-ccssGreen/90 z-40 transition-all duration-300 ease-in-out overflow-visible"
     id="activeSidebar" 
     :class="open ? 'w-72' : 'w-24'"
     x-cloak>
    
    <!-- Overlay for mobile -->
    <div x-show="open && window.innerWidth < 768" 
         x-transition.opacity
         class="fixed inset-0 bg-black/50 z-30 md:hidden"
         @click="open = false">
    </div>

    <!-- nav header -->
    <div class="flex items-center h-28 px-6 py-8 mt-2 relative border-b border-white/10 overflow-visible">
    <!-- Logo with slide and fade animation -->
    <div class="flex items-center absolute overflow-hidden"
         x-transition:enter="transition-all duration-700 ease-out"
         x-transition:enter-start="opacity-0 -translate-x-8"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition-all duration-500 ease-in"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 -translate-x-8"
         :class="open ? 'left-6' : 'opacity-0 pointer-events-none -translate-x-8 left-0'">
        <img src="images/CCSS.png" alt="CCSS Logo" 
             class="w-32 transform transition-all duration-500 ease-out hover:scale-105"> 
    </div>
    
    <!-- Collapse button with smooth centering animation -->
    <button class="w-10 h-10 flex items-center justify-center rounded-lg hover:bg-white/20 transition-all duration-1000 ease-[cubic-bezier(0.4,0,0.2,1)] hover:scale-110 active:scale-95 absolute overflow-visible"
            :class="open ? 'right-4' : 'left-1/2 transform -translate-x-1/2'"
            @click="open = !open"
            x-effect="if(open) { 
                $el.querySelector('i').classList.replace('fa-bars', 'fa-xmark'); 
                setTimeout(() => {
                    $el.querySelector('i').classList.add('rotate-180');
                }, 100);
            } else { 
                $el.querySelector('i').classList.replace('fa-xmark', 'fa-bars'); 
                $el.querySelector('i').classList.remove('rotate-180');
            }">
        <i class="fa-solid fa-bars text-lg transition-all duration-1000 ease-out transform"></i>
    </button>
</div>

    <!-- nav items -->
    <ul class="mt-6 px-3 flex flex-col gap-2 overflow-visible">
        <?php 
        $currentPage = basename($_SERVER['PHP_SELF']);
        ?>
        
        <!-- Dashboard Button -->
        <li class="nav-list group overflow-visible">
            <a href="dashboard.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'dashboard.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <!-- Icon container with stable position -->
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'dashboard.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-house text-center"></i>
                </div>
                
                <!-- Text container with proper animation -->
                <div class="flex-1 overflow-hidden ">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] items-center tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'dashboard.php' ? 'font-semibold' : ''; ?>">
                        Dashboard
                    </span>
                </div>
                
                
                
                <!-- Tooltip for collapsed state - now outside sidebar -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Dashboard
                    <!-- Tooltip arrow -->
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>

        <!-- Profile Button -->
        <li class="nav-list group overflow-visible">
            <a href="profile.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'profile.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'profile.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-circle-user text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'profile.php' ? 'font-semibold' : ''; ?>">
                        Profile
                    </span>
                </div>
                
                
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Profile
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>

        <!-- OJT Dropdown Menu -->
        <li class="nav-list group overflow-visible" x-data="{ isOpen: <?php echo ($currentPage == 'ojt.php' || $currentPage == 'trainee_hours.php') ? 'true' : 'false'; ?> }">
            <button @click="open ? isOpen = !isOpen : (window.location.href = 'ojt.php')" 
                    class="flex h-14 items-center rounded-xl p-3 w-full transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                           <?php echo ($currentPage == 'ojt.php' || $currentPage == 'trainee_hours.php') ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo ($currentPage == 'ojt.php' || $currentPage == 'trainee_hours.php') ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-user-tie text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block text-left
                                 <?php echo ($currentPage == 'ojt.php' || $currentPage == 'trainee_hours.php') ? 'font-semibold' : ''; ?>">
                        OJT
                    </span>
                </div>
                
                <i x-show="open" 
                   x-transition:enter="transition-all duration-300 ease-out delay-150"
                   x-transition:enter-start="opacity-0 translate-x-4"
                   x-transition:enter-end="opacity-100 translate-x-0"
                   x-transition:leave="transition-all duration-200 ease-in"
                   x-transition:leave-start="opacity-100 translate-x-0"
                   x-transition:leave-end="opacity-0 translate-x-4"
                   class="fa-solid fa-chevron-down text-xs transition-all duration-300 ease-in-out absolute right-3"
                   :class="isOpen ? 'transform rotate-180' : ''"></i>
                
                
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    OJT
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </button>
            
            <!-- Dropdown Content -->
            <ul x-show="isOpen && open" 
                x-transition:enter="transition-all duration-300 ease-out"
                x-transition:enter-start="opacity-0 max-h-0 -translate-y-2"
                x-transition:enter-end="opacity-100 max-h-40 translate-y-0"
                x-transition:leave="transition-all duration-200 ease-in"
                x-transition:leave-start="opacity-100 max-h-40 translate-y-0"
                x-transition:leave-end="opacity-0 max-h-0 -translate-y-2"
                class="ml-4 pl-8 mt-2 space-y-2 border-l-2 border-white/20">
                
                <!-- OJT Information -->
                <li>
                    <a href="ojt.php" 
                       class="flex h-10 items-center rounded-lg px-3 transition-all duration-200 ease-in-out group/item hover:scale-[1.01] overflow-hidden relative">
                        <div class="w-6 h-6 flex items-center justify-center rounded-md transition-all duration-300 ease-in-out group-hover/item:scale-110 flex-shrink-0 absolute left-5 z-10
                                   <?php echo $currentPage == 'ojt.php' ? 'bg-white text-ccssGreen' : 'bg-white/10'; ?>">
                            <i class="fa-solid fa-circle-info text-sm"></i>
                        </div>
                        <div class="flex-1 overflow-hidden">
                            <span class="ml-10 text-sm font-medium tracking-wide whitespace-nowrap block
                                         <?php echo $currentPage == 'ojt.php' ? 'font-semibold' : ''; ?>">
                                OJT Information
                            </span>
                        </div>
                    </a>
                </li>
                
                <!-- OJT Hours -->
                <li>
                    <a href="trainee_hours.php" 
                       class="flex h-10 items-center rounded-lg px-3 transition-all duration-200 ease-in-out group/item hover:scale-[1.01] overflow-hidden relative">
                        <div class="w-6 h-6 flex items-center justify-center rounded-md transition-all duration-300 ease-in-out group-hover/item:scale-110 flex-shrink-0 absolute left-5 z-10
                                   <?php echo $currentPage == 'trainee_hours.php' ? 'bg-white text-ccssGreen' : 'bg-white/10'; ?>">
                            <i class="fa-solid fa-business-time text-sm"></i>
                        </div>
                        <div class="flex-1 overflow-hidden">
                            <span class="ml-10 text-sm font-medium tracking-wide whitespace-nowrap block
                                         <?php echo $currentPage == 'trainee_hours.php' ? 'font-semibold' : ''; ?>">
                                OJT Hours
                            </span>
                        </div>
                    </a>
                </li>
            </ul>
        </li>
        
        <!-- Time Monitoring Button -->
        <li class="nav-list group overflow-visible">
            <a href="time_monitoring.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'time_monitoring.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'time_monitoring.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-clock text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'time_monitoring.php' ? 'font-semibold' : ''; ?>">
                        Time Monitoring
                    </span>
                </div>
                
                
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Time Monitoring
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>
        
        <!-- Monitor OJT Button -->
        <li class="nav-list group overflow-visible">
            <a href="view.php" target="_blank"
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'view.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'view.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-person-circle-question text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'view.php' ? 'font-semibold' : ''; ?>">
                        Monitor OJT
                    </span>
                </div>
                
                
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Monitor OJT
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>
        
        <!-- Equipments Button -->
        <li class="nav-list group overflow-visible">
            <a href="equipments.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'equipments.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'equipments.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-toolbox text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'equipments.php' ? 'font-semibold' : ''; ?>">
                        Equipments
                    </span>
                </div>
                
                
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Equipments
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>
        
        <!-- Lost and Found Button -->
        <li class="nav-list group overflow-visible">
            <a href="lost-and-found.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      <?php echo $currentPage == 'lost-and-found.php' ? 'bg-white/20 text-white shadow-lg' : 'hover:bg-white/10 hover:shadow-md'; ?>">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'lost-and-found.php' ? 'bg-white text-ccssGreen' : 'bg-white/10 group-hover:bg-white/20'; ?>">
                    <i class="fa-solid fa-circle-question text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block
                                 <?php echo $currentPage == 'lost-and-found.php' ? 'font-semibold' : ''; ?>">
                        Lost & Found
                    </span>
                </div>
                
                <?php if($currentPage == 'lost-and-found.php'): ?>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-1.5 h-8 bg-white rounded-full"></div>
                <?php endif; ?>
                
                <!-- Tooltip for collapsed state -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Lost & Found
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>

        <!-- Spacer before logout -->
        <div class="h-6"></div>

        <!-- Logout Button -->
        <li class="nav-list group mt-auto overflow-visible">
            <a href="databases/log-out.php" 
               class="flex h-14 items-center rounded-xl p-3 transition-all duration-300 ease-in-out group-hover:scale-[1.02] overflow-visible relative
                      hover:bg-gradient-to-r from-red-500/20 to-red-400/20 border-t border-white/10 pt-3">
                <div class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-300 ease-in-out group-hover:scale-110 flex-shrink-0 absolute left-5 z-10
                           <?php echo $currentPage == 'logout.php' ? 'bg-red-500 text-white' : 'bg-red-500/20 group-hover:bg-red-500/30'; ?>">
                    <i class="fa-solid fa-right-from-bracket text-center"></i>
                </div>
                
                <div class="flex-1 overflow-hidden">
                    <span x-show="open" 
                          x-transition:enter="transition-all duration-300 ease-out delay-100"
                          x-transition:enter-start="opacity-0 translate-x-8"
                          x-transition:enter-end="opacity-100 translate-x-0"
                          x-transition:leave="transition-all duration-200 ease-in"
                          x-transition:leave-start="opacity-100 translate-x-0"
                          x-transition:leave-end="opacity-0 translate-x-8"
                          class="font-medium text-[15px] tracking-wide ml-12 whitespace-nowrap block group-hover:text-red-200">
                        Log Out
                    </span>
                </div>
                
                <!-- Tooltip for collapsed state (green theme like others) -->
                <div x-show="!open" 
                     class="fixed left-20 ml-4 px-3 py-2 bg-gradient-to-r from-ccssGreen to-ccssGreen/90 text-white text-sm rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-all duration-300 whitespace-nowrap z-[60] pointer-events-none">
                    Log Out
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-0 h-0 border-t-[6px] border-b-[6px] border-r-[6px] border-t-transparent border-b-transparent border-r-ccssGreen"></div>
                </div>
            </a>
        </li>
    </ul>
</div>

<style>
/* Custom animations */
@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 0 5px rgba(255,255,255,0.5); }
    50% { box-shadow: 0 0 15px rgba(255,255,255,0.8); }
}

.shadow-glow {
    animation: pulse-glow 2s infinite;
}

/* Hide Alpine.js elements during initialization */
[x-cloak] { display: none !important; }

/* Ensure proper overflow for text */
.overflow-hidden {
    overflow: hidden;
}

.whitespace-nowrap {
    white-space: nowrap;
}

/* Smooth transitions */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}

/* Prevent layout shift */
.nav-list a,
.nav-list button {
    min-height: 56px; /* h-14 = 56px */
}

/* Ensure icons stay above text */
.z-10 {
    z-index: 10;
}

/* Ensure sidebar allows tooltips to show outside */
#activeSidebar {
    overflow: visible !important;
}

#activeSidebar > * {
    overflow: visible !important;
}

/* Add a subtle glow to tooltips */
.fixed[left="20"] {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15), 0 0 8px rgba(var(--ccssGreen-rgb), 0.2);
}

/* Ensure arrow color matches */
.border-r-ccssGreen {
    border-right-color: var(--ccssGreen) !important;
}

/* Animation delay classes */
.delay-100 {
    transition-delay: 100ms;
}

.delay-150 {
    transition-delay: 150ms;
}
</style> 

<!-- If you have custom CSS variables defined, add this -->
<style>
:root {
    --ccssGreen: rgb(10, 153, 22); /* Replace with your actual green color */
    --ccssGreen-rgb: 0, 128, 0; /* Replace with your green RGB values */
}
</style>