<?php

return [
    'taxi' => [
        'title' => 'Taxi booking software for Indian taxi owners', 'eyebrow' => 'Taxi booking software',
        'description' => 'Easy taxi booking software for Indian taxi owners and travel agencies. Take bookings, set fares, send drivers, make GST bills. Works in Hindi and English. Free trial.',
        'h1' => 'Taxi booking software that is easy for everyone', 'lead' => 'Stop writing bookings in a diary and WhatsApp. Take a booking in one minute, send the right car, and give a GST bill.',
        'shot' => 'booking-new',
        'pain' => [
            ['The same car is given to two customers', 'Busy cars and drivers cannot be selected again for the same time.'],
            ['Fare is calculated differently each time', 'Set your rate once. Every booking uses the same rate with night charge and GST.'],
            ['The balance payment is forgotten', 'Every booking shows how much is paid and how much is left.'],
            ['Customers keep calling: where is the driver?', 'The customer gets a link with driver name, car number and trip status.'],
        ],
        'features' => ['One-way, round trip, local, airport and hourly bookings', 'Automatic fare with driver allowance, night charge and GST', 'Quote on WhatsApp in one click', 'Trip start with customer OTP', 'GST bill and credit note in PDF', 'Your own booking page with your logo'],
        'faqs' => [
            ['Can I use it on my phone?', 'Yes. It opens in any mobile or computer browser. There is also an Android app.'],
            ['I have only 2 cars. Is it useful for me?', 'Yes. The Starter plan is made for small owners with up to 5 cars.'],
            ['Do I need computer knowledge?', 'No. If you can use WhatsApp, you can use this. The guide and video are in Hindi and English.'],
        ],
    ],
    'fleet' => [
        'title' => 'Fleet management software in India', 'eyebrow' => 'Fleet management software',
        'description' => 'Simple fleet management software for companies, schools and transport owners in India. Track paper expiry, fuel, mileage, service, tyres, EMI and cost per km of each vehicle.',
        'h1' => 'Know what every vehicle costs you', 'lead' => 'Papers, fuel, service, tyres, EMI and drivers of all your vehicles in one place. We remind you before anything expires.',
        'shot' => 'vehicles',
        'pain' => [
            ['Insurance or permit expired and nobody noticed', 'You get a reminder 30, 15, 7 and 1 day before.'],
            ['Fuel cost is high but you don’t know why', 'See the mileage of every fill. A sudden drop is marked for you.'],
            ['Service is done late and the car breaks down', 'Set the next service by date or km and get a reminder.'],
            ['Nobody knows the real cost of a car', 'See ₹ per km for each vehicle and each department.'],
        ],
        'features' => ['Paper expiry reminders for every vehicle and driver', 'Fuel, mileage and service history', 'Trips for staff and departments without billing', 'Tyres, battery, challan and insurance claims', 'Loan EMI and vehicle value', 'Daily vehicle check from the driver’s phone'],
        'faqs' => [
            ['We do not give taxis on rent. Can we still use it?', 'Yes. Choose “Company fleet” when you sign up. You will see only fleet features, no fare or booking screens.'],
            ['Is a GPS device needed?', 'No. The driver app shares location during a trip. No extra device is needed.'],
            ['Can I download the data?', 'Yes. Reports can be downloaded in CSV and opened in Excel.'],
        ],
    ],
    'contract' => [
        'title' => 'Vehicle contract billing and log sheet software', 'eyebrow' => 'Vehicles on company contract',
        'description' => 'For owners who give cars, tippers, trucks, JCB and machines to companies, mines and plants on contract. Daily attendance, log sheet PDF, monthly GST bill, TDS and pending payment in one place.',
        'h1' => 'Your vehicles work in a company? The bill makes itself.', 'lead' => 'The driver presses one button every day. At month end your GST bill and log sheet are ready. Works for one car or a hundred dumpers.',
        'shot' => 'contracts',
        'pain' => [
            ['Log sheet papers get lost or do not match', 'The driver fills attendance on the phone every day. The log sheet PDF is ready to sign and stamp.'],
            ['Making the monthly bill takes two days', 'Breakdown days, extra km, hours and minimum guarantee are calculated for you. Just press “Make bill”.'],
            ['You forget which bill is still unpaid', 'Every bill shows what came, how much TDS was cut and how many days late the rest is.'],
            ['You don’t know if a vehicle earns or loses', 'See income, diesel, service cost and profit of each vehicle every month.'],
        ],
        'features' => ['Rate per month, day, hour, km, ton or trip', 'Cars, tippers, trailers, tankers, JCB, cranes and other machines', 'One-tap attendance from the driver’s phone, in Hindi or English', 'GST bill (CGST + SGST, IGST or reverse charge) with your bank account on it', 'Log sheet PDF with place for the company’s sign and stamp', 'TDS, penalty and diesel cuts', 'Reminder before a contract or a vehicle paper ends'],
        'faqs' => [
            ['Does the company also need this software?', 'No. Only you and your drivers use it. You give the company the bill and log sheet as PDF or print.'],
            ['Does the money come through AaoChaleTaxi?', 'No. Your own bank account is printed on the bill, so the company pays you directly.'],
            ['My driver is not good with phones. Will it work?', 'Yes. There are three big buttons: Worked, Stood idle and Broken down. You can also fill attendance for all vehicles yourself on one page.'],
            ['My bill runs from 26th to 25th. Is that possible?', 'Yes. Choose any dates up to one month. The next bill follows the same dates.'],
        ],
    ],
    'driver' => [
        'title' => 'Taxi driver app for your drivers', 'eyebrow' => 'Driver app',
        'description' => 'Free taxi driver app with every AaoChaleTaxi plan. Trips, map, OTP start, daily car check and earnings in Hindi and English.',
        'h1' => 'One simple app for your drivers', 'lead' => 'The driver sees the trip, opens the map, starts with the OTP and writes the km. You see everything at once.',
        'shot' => 'driver-trip', 'portrait' => true,
        'pain' => [
            ['You call the driver again and again', 'New trips appear in the app with address and customer number.'],
            ['The driver writes the wrong km', 'Start km and end km are saved in the trip, and the fare is made from them.'],
            ['Fights about payment at month end', 'The driver can see his or her own trips and earnings at any time.'],
            ['The car problem is told too late', 'The daily check list sends you an alert the same morning.'],
        ],
        'features' => ['Today’s trips and old trips', 'Open the route in Google Maps', 'Start the trip with customer OTP', 'Write toll and parking on the spot', 'Daily car check with photo', 'Hindi and English'],
        'faqs' => [
            ['Is the driver app free?', 'Yes. It is included in every plan.'],
            ['Does it work on a low-price phone?', 'Yes. It is very small and works on ordinary Android phones. On iPhone it opens in Safari.'],
            ['What if a driver leaves?', 'Turn off the app login with one click. Your records stay with you.'],
        ],
    ],
];
