<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medipharma | Unified Management Platform</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        body: ['"Inter"', 'sans-serif'],
                        serif: ['"Playfair Display"', 'serif'],
                    },
                    colors: {
                        brand: {
                            dark: '#0d1b2a',  // From medicine.php
                            blue: '#415a77',  // From medicine.php
                            indigo: '#4f46e5', // From restaurent.php
                            teal: '#2a9d8f',   // From medicine.php
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* Custom Glassmorphism & Utilities */
        body { background-color: #f8fafc; overflow-x: hidden; }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        .blob {
            position: absolute;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.6;
            animation: float 10s infinite ease-in-out;
        }
        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(20px, -20px) scale(1.1); }
            100% { transform: translate(0, 0) scale(1); }
        }
        .nav-link {
            position: relative;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: #4f46e5;
            transition: width 0.3s;
        }
        .nav-link:hover::after { width: 100%; }
    </style>
</head>
<body class="text-gray-800 font-body antialiased">

    <div class="blob bg-blue-200 w-96 h-96 rounded-full top-0 left-0 mix-blend-multiply"></div>
    <div class="blob bg-teal-100 w-96 h-96 rounded-full top-40 right-0 mix-blend-multiply animation-delay-2000"></div>

    <nav class="fixed w-full z-50 transition-all duration-300 glass-card shadow-sm top-0">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <a href="#" class="text-2xl font-bold font-serif text-brand-dark tracking-tight flex items-center gap-2">
                <i class="ri-heart-pulse-fill text-brand-indigo"></i> Medipharma
            </a>
            <div class="hidden md:flex gap-8 font-medium text-gray-600">
                <a href="#features" class="nav-link hover:text-brand-indigo transition">Features</a>
                <a href="#why-us" class="nav-link hover:text-brand-indigo transition">Why Us</a>
                <a href="#benefits" class="nav-link hover:text-brand-indigo transition">Benefits</a>
                <a href="#reviews" class="nav-link hover:text-brand-indigo transition">Reviews</a>
            </div>
            <a href="#get-started" class="hidden md:block bg-brand-dark text-white px-6 py-2.5 rounded-full font-medium hover:bg-gray-800 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                Get Started
            </a>
        </div>
    </nav>

    <header class="pt-32 pb-20 px-6 relative">
        <div class="max-w-7xl mx-auto text-center" data-aos="fade-up">
            <span class="bg-indigo-50 text-brand-indigo px-4 py-1.5 rounded-full text-sm font-bold tracking-wide uppercase mb-6 inline-block border border-indigo-100">
                The Future of Management
            </span>
            <h1 class="text-5xl md:text-7xl font-bold font-sans text-brand-dark mb-6 leading-tight">
                Unified Platform for <br>
                <span class="bg-clip-text text-transparent bg-gradient-to-r from-brand-indigo to-brand-teal">Healthcare & Services</span>
            </h1>
            <p class="text-xl text-gray-500 max-w-2xl mx-auto mb-10 leading-relaxed">
                Seamlessly manage your Pharmacy, Medical Practice, or Restaurant with our suite of lightweight, data-driven tools. No setup required.
            </p>
            
            <div id="get-started" class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto mt-12">
                <a href="pharma/medicine.php" class="group relative bg-white p-8 rounded-2xl shadow-lg border border-gray-100 hover:border-brand-blue transition-all duration-300 transform hover:-translate-y-2" data-aos="fade-up" data-aos-delay="100">
                    <div class="absolute top-0 left-0 w-full h-1 bg-brand-blue rounded-t-2xl"></div>
                    <div class="w-14 h-14 bg-blue-50 rounded-xl flex items-center justify-center mb-4 group-hover:bg-brand-blue group-hover:text-white transition-colors text-brand-blue text-2xl">
                        <i class="ri-capsule-fill"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2 font-sans">Pharmacy</h3>
                    <p class="text-gray-500 mb-4 text-sm">Inventory, Invoicing & Expiry Tracking.</p>
                    <div class="flex items-center text-brand-blue font-semibold group-hover:gap-2 transition-all">
                        Continue <i class="ri-arrow-right-line ml-1"></i>
                    </div>
                </a>

                <a href="doctor/doctor.php" class="group relative bg-white p-8 rounded-2xl shadow-lg border border-gray-100 hover:border-gray-800 transition-all duration-300 transform hover:-translate-y-2" data-aos="fade-up" data-aos-delay="200">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gray-900 rounded-t-2xl"></div>
                    <div class="w-14 h-14 bg-gray-50 rounded-xl flex items-center justify-center mb-4 group-hover:bg-gray-900 group-hover:text-white transition-colors text-gray-900 text-2xl">
                        <i class="ri-stethoscope-fill"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2 font-sans">Doctor</h3>
                    <p class="text-gray-500 mb-4 text-sm">Prescriptions, Patient History & diagnosis.</p>
                    <div class="flex items-center text-gray-900 font-semibold group-hover:gap-2 transition-all">
                        Continue <i class="ri-arrow-right-line ml-1"></i>
                    </div>
                </a>

                <a href="restaurent/restaurent.php" class="group relative bg-white p-8 rounded-2xl shadow-lg border border-gray-100 hover:border-brand-indigo transition-all duration-300 transform hover:-translate-y-2" data-aos="fade-up" data-aos-delay="300">
                    <div class="absolute top-0 left-0 w-full h-1 bg-brand-indigo rounded-t-2xl"></div>
                    <div class="w-14 h-14 bg-indigo-50 rounded-xl flex items-center justify-center mb-4 group-hover:bg-brand-indigo group-hover:text-white transition-colors text-brand-indigo text-2xl">
                        <i class="ri-restaurant-2-fill"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2 font-sans">Restaurant</h3>
                    <p class="text-gray-500 mb-4 text-sm">Menu, Orders, GST & Revenue Forecast.</p>
                    <div class="flex items-center text-brand-indigo font-semibold group-hover:gap-2 transition-all">
                        Continue <i class="ri-arrow-right-line ml-1"></i>
                    </div>
                </a>
            </div>
        </div>
    </header>

    <section id="why-us" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold font-sans text-brand-dark mb-4">Why Choose Medipharma?</h2>
                <p class="text-gray-500">Built for speed, privacy, and simplicity.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-5 gap-8">
                <div class="text-center p-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="w-16 h-16 mx-auto bg-green-50 text-green-600 rounded-full flex items-center justify-center text-2xl mb-4">
                        <i class="ri-money-dollar-circle-line"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-2">Free Forever</h3>
                    <p class="text-sm text-gray-500">Open platforms with no hidden subscription fees or trials.</p>
                </div>
                <div class="text-center p-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="w-16 h-16 mx-auto bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-2xl mb-4">
                        <i class="ri-shield-keyhole-line"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-2">Privacy First</h3>
                    <p class="text-sm text-gray-500">Data is stored in local JSON files. You own your data completely.</p>
                </div>
                <div class="text-center p-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="w-16 h-16 mx-auto bg-purple-50 text-purple-600 rounded-full flex items-center justify-center text-2xl mb-4">
                        <i class="ri-rocket-line"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-2">Zero Setup</h3>
                    <p class="text-sm text-gray-500">No database installation required. Just plug and play.</p>
                </div>
                <div class="text-center p-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="w-16 h-16 mx-auto bg-orange-50 text-orange-600 rounded-full flex items-center justify-center text-2xl mb-4">
                        <i class="ri-smartphone-line"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-2">Responsive</h3>
                    <p class="text-sm text-gray-500">Works perfectly on Desktops, Tablets, and Mobile phones.</p>
                </div>
                <div class="text-center p-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="w-16 h-16 mx-auto bg-teal-50 text-brand-teal rounded-full flex items-center justify-center text-2xl mb-4">
                        <i class="ri-pie-chart-2-line"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-2">Analytics</h3>
                    <p class="text-sm text-gray-500">Built-in forecasting and profit/loss calculation.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="benefits" class="py-20 bg-gray-50 border-t border-gray-200">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex flex-col md:flex-row gap-12 items-center">
                <div class="w-full md:w-1/2" data-aos="fade-right">
                    <span class="text-brand-indigo font-bold tracking-wider uppercase text-sm">Benefits</span>
                    <h2 class="text-3xl md:text-4xl font-bold font-sans text-brand-dark mt-2 mb-6">Smart Management for Smarter Business</h2>
                    <div class="space-y-6">
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-indigo-100 text-brand-indigo flex items-center justify-center"><i class="ri-time-line"></i></div>
                            <div>
                                <h4 class="font-bold text-gray-900">Save Time</h4>
                                <p class="text-gray-500 text-sm">Automated calculations for totals, taxes, and discounts remove manual errors.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-teal-100 text-brand-teal flex items-center justify-center"><i class="ri-file-excel-2-line"></i></div>
                            <div>
                                <h4 class="font-bold text-gray-900">Data Portability</h4>
                                <p class="text-gray-500 text-sm">Export your inventory, sales, and expenses to CSV instantly for external reporting.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-100 text-brand-blue flex items-center justify-center"><i class="ri-line-chart-line"></i></div>
                            <div>
                                <h4 class="font-bold text-gray-900">Financial Clarity</h4>
                                <p class="text-gray-500 text-sm">Real-time tracking of revenue, profit, and miscellaneous expenditures.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-pink-100 text-pink-600 flex items-center justify-center"><i class="ri-user-smile-line"></i></div>
                            <div>
                                <h4 class="font-bold text-gray-900">Customer Relationships</h4>
                                <p class="text-gray-500 text-sm">Track purchasing history and patient details to provide personalized service.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center"><i class="ri-error-warning-line"></i></div>
                            <div>
                                <h4 class="font-bold text-gray-900">Risk Reduction</h4>
                                <p class="text-gray-500 text-sm">Automated alerts for low stock and expiring medicines prevent losses.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w-full md:w-1/2 relative" data-aos="fade-left">
                    <div class="bg-white p-6 rounded-2xl shadow-2xl border border-gray-100 relative z-10">
                        <div class="flex justify-between items-center mb-6 border-b pb-4">
                            <div>
                                <div class="h-2 w-24 bg-gray-200 rounded mb-2"></div>
                                <div class="h-2 w-16 bg-gray-100 rounded"></div>
                            </div>
                            <div class="h-8 w-8 bg-brand-indigo rounded-full opacity-20"></div>
                        </div>
                        <div class="space-y-3">
                            <div class="h-12 bg-gray-50 rounded-lg w-full flex items-center px-4"><div class="h-2 w-full bg-gray-200 rounded"></div></div>
                            <div class="h-12 bg-gray-50 rounded-lg w-full flex items-center px-4"><div class="h-2 w-3/4 bg-gray-200 rounded"></div></div>
                            <div class="h-12 bg-gray-50 rounded-lg w-full flex items-center px-4"><div class="h-2 w-5/6 bg-gray-200 rounded"></div></div>
                        </div>
                        <div class="mt-6 flex justify-between">
                            <div class="h-10 w-24 bg-gray-100 rounded"></div>
                            <div class="h-10 w-32 bg-brand-indigo rounded shadow-lg shadow-indigo-500/30"></div>
                        </div>
                    </div>
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-gradient-to-br from-brand-teal to-brand-blue rounded-full mix-blend-multiply filter blur-2xl opacity-30 animate-pulse"></div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="py-20">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold font-sans text-brand-dark">Powerful Modules</h2>
                <p class="text-gray-500 mt-2">A closer look at what each platform offers.</p>
            </div>

            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden mb-12" data-aos="fade-up">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="col-span-4 bg-brand-blue text-white p-8 flex flex-col justify-center">
                        <i class="ri-capsule-line text-5xl mb-4 opacity-80"></i>
                        <h3 class="text-2xl font-bold mb-2 font-serif">Pharma Manager</h3>
                        <p class="opacity-80 text-sm">Complete medical store inventory and sales control.</p>
                        <a href="pharma/medicine.php" class="mt-6 inline-block bg-white/20 backdrop-blur-sm border border-white/30 py-2 px-4 rounded hover:bg-white hover:text-brand-blue transition">Launch Module</a>
                    </div>
                    <div class="col-span-8 p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Stock & Inventory:</strong> Track purchase cost, sale price, quantity, and auto-deduction on sale.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Smart Alerts:</strong> Automatic notifications for low stock (based on usage) and expiring items.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Invoice Builder:</strong> Professional invoices with tax, discount, and customer age/phone details.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Predictive Analytics:</strong> Algorithms that predict next week's sales and stock-out dates.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Expense Tracking:</strong> Log operational expenses to calculate true Net Profit.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-teal mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>CSV Exports:</strong> Download Inventory, Sales, and Financial reports instantly.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden mb-12" data-aos="fade-up">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="col-span-4 bg-gray-900 text-white p-8 flex flex-col justify-center order-1 md:order-2">
                        <i class="ri-nurse-line text-5xl mb-4 opacity-80"></i>
                        <h3 class="text-2xl font-bold mb-2 font-serif">Doctor Portal</h3>
                        <p class="opacity-80 text-sm">Streamlined patient diagnosis and prescription management.</p>
                        <a href="doctor/doctor.php" class="mt-6 inline-block bg-white/20 backdrop-blur-sm border border-white/30 py-2 px-4 rounded hover:bg-white hover:text-gray-900 transition">Launch Module</a>
                    </div>
                    <div class="col-span-8 p-8 order-2 md:order-1">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Digital Prescriptions:</strong> Add symptoms, diagnosis, medicines (w/ timing & dosage), and services.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Patient Database:</strong> Auto-fill returning patient details and view appointment history.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Viral Tracking:</strong> Dashboard highlights top 5 viral symptoms trending in the last 30 days.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Public Share Links:</strong> Generate shareable links for invoices and prescriptions.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Revenue Dashboard:</strong> Track income over the last 30 days visually.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-gray-900 mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Service Billing:</strong> Add consulting fees, procedures, and apply GST/Discounts.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden" data-aos="fade-up">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="col-span-4 bg-brand-indigo text-white p-8 flex flex-col justify-center">
                        <i class="ri-goblet-line text-5xl mb-4 opacity-80"></i>
                        <h3 class="text-2xl font-bold mb-2 font-serif">Bistro Connect</h3>
                        <p class="opacity-80 text-sm">Efficient management for Cafes, Canteens, and Restaurants.</p>
                        <a href="restaurent/restaurent.php" class="mt-6 inline-block bg-white/20 backdrop-blur-sm border border-white/30 py-2 px-4 rounded hover:bg-white hover:text-brand-indigo transition">Launch Module</a>
                    </div>
                    <div class="col-span-8 p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Menu Management:</strong> Add items, set prices, and toggle availability status instantly.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Order Processing:</strong> Quick-add interface for billing multiple items to customers.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Sales Analytics:</strong> Identify "Best Selling" and "Low Performing" items automatically.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Revenue Forecast:</strong> Predict next month's revenue based on current trends.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Tax & Discounts:</strong> Toggle GST and Discounts on the fly during billing.</span>
                            </div>
                            <div class="flex items-start gap-3">
                                <i class="ri-checkbox-circle-fill text-brand-indigo mt-1"></i>
                                <span class="text-gray-700 text-sm"><strong>Customer Search:</strong> Auto-fetch details by phone number for faster checkout.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <section id="reviews" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold font-sans text-brand-dark">Trusted by Professionals</h2>
                <p class="text-gray-500 mt-2">See what our users have to say.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="100">
                    <div class="flex text-yellow-400 mb-4">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                    </div>
                    <p class="text-gray-600 mb-6 italic">"The expiry alert feature in the Pharma module saved me thousands. I used to throw away expired stock, now I put them on sale before they expire. Incredibly useful."</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-brand-blue rounded-full text-white flex items-center justify-center font-bold">R</div>
                        <div>
                            <h5 class="font-bold text-sm text-gray-900">Rajesh Kumar</h5>
                            <span class="text-xs text-gray-500">Pharmacist</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="200">
                    <div class="flex text-yellow-400 mb-4">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-half-fill"></i>
                    </div>
                    <p class="text-gray-600 mb-6 italic">"I love the minimalism of the Doctor portal. It doesn't distract me with complex menus. I can generate a prescription and print it in under a minute."</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gray-800 rounded-full text-white flex items-center justify-center font-bold">D</div>
                        <div>
                            <h5 class="font-bold text-sm text-gray-900">Dr. Sarah Jenkins</h5>
                            <span class="text-xs text-gray-500">General Physician</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="300">
                    <div class="flex text-yellow-400 mb-4">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                    </div>
                    <p class="text-gray-600 mb-6 italic">"Forecasting sales helps me prep my kitchen for the week. The interface is clean and looks great on my iPad at the counter."</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-brand-indigo rounded-full text-white flex items-center justify-center font-bold">A</div>
                        <div>
                            <h5 class="font-bold text-sm text-gray-900">Arun Singh</h5>
                            <span class="text-xs text-gray-500">Café Owner</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-white border-t border-gray-200 pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                <div class="col-span-1 md:col-span-2">
                    <a href="#" class="text-2xl font-bold font-serif text-brand-dark tracking-tight flex items-center gap-2 mb-4">
                        <i class="ri-heart-pulse-fill text-brand-indigo"></i> Medipharma
                    </a>
                    <p class="text-gray-500 text-sm max-w-xs">
                        Empowering small businesses and clinics with free, powerful, and privacy-focused management tools.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 mb-4">Modules</h4>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><a href="pharma/medicine.php" class="hover:text-brand-indigo">Pharmacy Store</a></li>
                        <li><a href="doctor/doctor.php" class="hover:text-brand-indigo">Doctor Portal</a></li>
                        <li><a href="restaurent/restaurent.php" class="hover:text-brand-indigo">Restaurant POS</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><a href="#why-us" class="hover:text-brand-indigo">Why Us</a></li>
                        <li><a href="#features" class="hover:text-brand-indigo">Features</a></li>
                        <li><a href="#reviews" class="hover:text-brand-indigo">Reviews</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-100 pt-8 flex flex-col md:flex-row justify-between items-center">
                <p class="text-sm text-gray-500">&copy; 2025 Medipharma. All rights reserved.</p>
                <p class="text-sm font-medium text-brand-indigo mt-2 md:mt-0">
                    Made by Abhineet Raj
                </p>
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true,
            offset: 100,
            easing: 'ease-out-cubic'
        });
    </script>
</body>
</html>