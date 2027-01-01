<?php

// User guide (English). Each topic: icon, title, intro, shot (public/media/shots/<shot>-<lang>.webp), steps, tips.
return [
    'getting-started' => [
        'icon' => 'rocket-takeoff', 'title' => 'Start in 10 minutes', 'shot' => 'dashboard',
        'intro' => 'Create your account, add one car and one driver, and take your first booking today.',
        'steps' => [
            ['Create your account', 'Open “Start free trial”. Choose what you run: taxi, company fleet or both. Fill your business name, city and mobile number. No card is needed.'],
            ['Upload your papers', 'Go to “KYC documents” and upload PAN, and GST if you have it. Our team checks them and turns your account on.'],
            ['Add your first car', 'Go to “Vehicles” → “Add vehicle”. Number, model, seats and paper dates are enough.'],
            ['Add your first driver', 'Go to “Drivers” → “Add driver”. Set a password in “Driver app access” so the driver can use the app.'],
            ['Take a booking', 'Press “New booking”. The fare is calculated on its own.'],
        ],
        'tips' => ['Want to look first? Open the live demo. You do not need an account.', 'Use the EN / हिन्दी button to change the language at any time.'],
    ],
    'vehicles' => [
        'icon' => 'car-front', 'title' => 'Add cars and their papers', 'shot' => 'vehicles',
        'intro' => 'Keep every car, its papers and its costs in one place. We remind you before a paper expires.',
        'steps' => [
            ['Open Vehicles', 'In the left menu press “Vehicles”, then “Add vehicle”.'],
            ['Fill the car details', 'Write the number, category, company, model, fuel and seats.'],
            ['Put the expiry dates', 'Add insurance, permit, fitness and PUC dates. You get reminders 30, 15, 7 and 1 day before.'],
            ['Upload the papers', 'Open the car and go to “Documents”. Upload a photo or PDF of RC, insurance and permit.'],
            ['Car in the workshop?', 'Set the status to “In maintenance”. Nobody can put that car on a booking by mistake.'],
        ],
        'tips' => ['A red or yellow badge means a paper is expired or about to expire.', 'For a car of another owner choose “Attached” and add the owner’s rate. Their payout is then calculated for you.'],
    ],
    'drivers' => [
        'icon' => 'person-badge', 'title' => 'Add drivers', 'shot' => 'drivers',
        'intro' => 'Save licence details, salary type and give each driver the free driver app.',
        'steps' => [
            ['Open Drivers', 'Press “Drivers” and then “Add driver”.'],
            ['Fill the details', 'Write name, mobile number, licence number and licence expiry date.'],
            ['Choose how you pay', 'Monthly salary, fixed amount per trip, or commission %.'],
            ['Give app login', 'In “Driver app access” set a password. The driver logs in with mobile number and this password.'],
        ],
        'tips' => ['Never write the full Aadhaar number. Only the last 4 digits are needed.', 'A driver who left? Use “Remove driver”. The app login stops at once and old records stay safe.'],
    ],
    'fares' => [
        'icon' => 'calculator', 'title' => 'Set your fare rates', 'shot' => 'fares',
        'intro' => 'Set your rate once. After that every booking calculates its own fare.',
        'steps' => [
            ['Open Fare rules', 'Basic rates are already filled. Change them to your own rates.'],
            ['Pick car and trip type', 'For example Sedan and Outstation one-way.'],
            ['Write your rates', 'Per km rate, minimum km, driver allowance, night charge and GST %.'],
            ['Save', 'The next booking will use the new rate. Old bookings do not change.'],
        ],
        'tips' => ['Toll, parking and state tax are added on each booking, not here.'],
    ],
    'bookings' => [
        'icon' => 'journal-bookmark', 'title' => 'Take a booking', 'shot' => 'booking-new',
        'intro' => 'A customer called? Make the booking while you talk. It takes about one minute.',
        'steps' => [
            ['Press New booking', 'Choose the trip type: one-way, round trip, local, airport or hourly.'],
            ['Write customer and trip', 'Name, mobile, pickup, drop, date and time.'],
            ['Check the fare', 'The fare is shown on the right as you type. Add toll or discount if needed.'],
            ['Save booking', 'The booking is saved as a quote. Press “Send on WhatsApp” to share it.'],
            ['Customer said yes?', 'Press “Mark confirmed”. If you got an advance, add it in “Payments”.'],
        ],
        'tips' => ['Two staff cannot give the same car to two customers. The software stops it.', 'The customer gets a link to see the trip, the driver and the bill.'],
    ],
    'trips' => [
        'icon' => 'signpost-split', 'title' => 'Send a car, start and finish the trip', 'shot' => 'booking-show',
        'intro' => 'Choose a free car and driver. The trip starts only with the customer’s OTP.',
        'steps' => [
            ['Open the booking', 'Press “Assign vehicle & driver”. Only free cars and drivers can be chosen.'],
            ['Driver gets the trip', 'It shows in the driver app with pickup, drop and customer number.'],
            ['Start with OTP', 'The customer tells the 4-digit OTP. The driver types it with the starting km.'],
            ['Complete the trip', 'The driver writes the closing km, toll and parking. The final fare is ready.'],
        ],
        'tips' => ['Driver has no smartphone? You can start and complete the trip from your own screen.'],
    ],
    'payments' => [
        'icon' => 'receipt', 'title' => 'Payments and GST bill', 'shot' => 'invoices',
        'intro' => 'Write every payment and give a GST bill in two clicks.',
        'steps' => [
            ['Add a payment', 'Open the booking → “Payments”. Choose advance or balance, amount, and cash, UPI, card or bank.'],
            ['Make the bill', 'After the trip is complete, press “Issue invoice”. Add the customer’s GSTIN for a company bill.'],
            ['Share it', 'Download the PDF, or send the customer link on WhatsApp.'],
            ['Mistake in the bill?', 'Use “Correct (credit note)”, then make a new bill. This is the right way for GST.'],
        ],
        'tips' => ['Open “Invoices” to see all bills. “Reports” → “GST” helps your accountant.'],
    ],
    'booking-page' => [
        'icon' => 'window', 'title' => 'Get bookings from your own page', 'shot' => 'microsite',
        'intro' => 'You get your own booking page with your name and logo. Share the link and customers can book by themselves.',
        'steps' => [
            ['Open Business profile', 'Add your logo, colour and a few lines about your service.'],
            ['Turn on the page', 'Switch on “Accept bookings on my page”.'],
            ['Share the link', 'Put it in WhatsApp status, Google Business Profile, Instagram and on your visiting card.'],
            ['Get more customers', 'Turn on “Marketplace” and write your cities. Travellers can then find you on AaoChaleTaxi.'],
        ],
        'tips' => ['Each customer’s mobile number is checked by OTP, so fake bookings are fewer.'],
    ],
    'fleet-trips' => [
        'icon' => 'buildings', 'title' => 'Company fleet trips', 'shot' => 'fleet-trips',
        'intro' => 'Do you run cars for your own company, school or staff? Plan trips without any booking or fare.',
        'steps' => [
            ['Make departments', 'For example Sales, Staff pickup or Site work.'],
            ['Press New trip', 'Choose car, driver, time, purpose and department.'],
            ['Driver runs the trip', 'The driver writes start km and end km in the app.'],
            ['See the cost', 'Open “Fleet cost report” for ₹ per km of each car and each department.'],
        ],
        'tips' => ['This part shows when your account type is Fleet or Both.'],
    ],
    'expenses' => [
        'icon' => 'wallet2', 'title' => 'Fuel, service and other costs', 'shot' => 'expenses',
        'intro' => 'Write the cost when it happens. At month end you will know what each car really earned.',
        'steps' => [
            ['Open the car', 'Go to “Expenses & fuel” and press “Add expense”.'],
            ['Fuel entry', 'Write amount, litres and odometer km. Tick “Full tank” to see the mileage.'],
            ['Service entry', 'In “Maintenance” write the work and the next service date or km. You will get a reminder.'],
            ['Office costs', 'Rent, salary and phone bills go in “Expenses” in the menu.'],
        ],
        'tips' => ['A warning on mileage can mean a leak, theft or a wrong entry.', 'Tyres, battery, challan and car loan EMI have their own place too.'],
    ],
    'payouts' => [
        'icon' => 'cash-coin', 'title' => 'Driver and owner payment', 'shot' => 'payouts',
        'intro' => 'Trips, salary or commission are added up for you. No need for a diary.',
        'steps' => [
            ['Open Driver payouts', 'Choose the driver and the dates.'],
            ['Check the total', 'You see trips, earnings, advance already paid and the amount left.'],
            ['Record the payment', 'Write the amount, any deduction and the UPI or bank reference.'],
            ['Attached cars', 'Use “Owner payouts” in the same way for car owners.'],
        ],
        'tips' => ['Drivers can see their own earnings in the driver app, so there are fewer arguments.'],
    ],
    'reports' => [
        'icon' => 'graph-up-arrow', 'title' => 'See your profit', 'shot' => 'reports',
        'intro' => 'Know your income, costs and profit for any dates.',
        'steps' => [
            ['Open Reports', 'Choose this month, last month or your own dates.'],
            ['Look at each car', '“Vehicle-wise” shows which car earns and which one only costs.'],
            ['Download', 'Press “Export CSV” to open it in Excel or send it to your accountant.'],
        ],
        'tips' => ['Write fuel and service costs every day. Then the profit shown is correct.'],
    ],
    'staff' => [
        'icon' => 'people', 'title' => 'Give your staff their own login', 'shot' => 'staff',
        'intro' => 'Your office person can take bookings without seeing your profit.',
        'steps' => [
            ['Choose a role', 'Open “Roles & access”. Use a ready role or make your own.'],
            ['Add the person', 'Open “Staff”, add name, mobile, password and role.'],
            ['Someone left?', 'Turn their account off. They cannot log in any more.'],
        ],
        'tips' => ['Never share your own password. A separate login shows who did what.'],
    ],
    'driver-app' => [
        'icon' => 'phone', 'title' => 'Driver app: for drivers', 'shot' => 'driver-home', 'portrait' => true,
        'intro' => 'A simple app for the driver: today’s trips, map, OTP start and earnings.',
        'steps' => [
            ['Install the app', 'Open aaochaletaxi.com/download-app on the phone and install it.'],
            ['Log in', 'Use your mobile number and the password given by your owner. Tick “Keep me logged in”.'],
            ['Go on duty', 'Press the duty button at the top. Green means you are on duty.'],
            ['Check the car', 'Every morning open “Check” and mark tyres, brakes, lights and papers.'],
            ['Run the trip', 'Open the trip → “Navigate” → take the OTP → “Start trip”. At the end write the km and press “Complete trip”.'],
            ['See your earnings', 'Open “Earnings” to see trips and payments.'],
        ],
        'tips' => ['Allow location and notifications when the phone asks. New trips then reach you quickly.'],
    ],
    'travellers' => [
        'icon' => 'person-walking', 'title' => 'For travellers: book a taxi', 'shot' => 'marketplace',
        'intro' => 'Need a cab? Ask for a fare or compare operators in your city.',
        'steps' => [
            ['Tell us your trip', 'Open “Book a cab” and fill pickup, drop and date.'],
            ['See the fare', 'Compare operators, or ask for a quote. Your mobile is checked with an OTP.'],
            ['Get the driver details', 'You get a link with driver name, car number and your trip OTP.'],
            ['Start the trip', 'Tell the OTP to the driver only after you sit in the car.'],
        ],
        'tips' => ['You can cancel from the same link. Please read the cancellation policy first.'],
    ],
    'problems' => [
        'icon' => 'life-preserver', 'title' => 'Common problems', 'shot' => null,
        'intro' => 'Quick answers to the questions we hear most.',
        'steps' => [
            ['I forgot my password', 'On the login page press “Forgot password?” and write your email. Drivers should ask their owner for a new password.'],
            ['My account says pending', 'Upload your KYC documents. We check them and turn on your account.'],
            ['No car shows while assigning', 'Look at “Vehicles”. The car may be busy, off, in maintenance or have an expired paper.'],
            ['The driver gets no alert', 'Allow notifications for the app in phone settings, and keep the internet on.'],
            ['My trial or plan ended', 'Open “Subscription” and renew. Your data stays safe.'],
            ['Still stuck?', 'Open “Support” in the menu, or send us a WhatsApp message. We will help you.'],
        ],
        'tips' => [],
    ],
];
