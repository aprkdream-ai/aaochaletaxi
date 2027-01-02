<?php

/*
 * Articles for owners (/blog). Keys are the URL. Same keys and same number of sections in hi/articles.php.
 * Section: h (heading), p (paragraphs), list, table (first row = head). "solution" = matching page in solutions.php.
 * Change "updated" when the facts are checked again; tax rules were last checked on that day.
 */
return [
    'give-vehicle-on-contract-to-company' => [
        'title' => 'How to give your vehicle on contract to a company', 'updated' => '2027-01-02', 'solution' => 'contract', 'icon' => 'building-check',
        'description' => 'Give your car, tipper, truck or JCB on monthly contract to a mine, plant or company: papers needed, how to set the rate, GST, TDS, log sheet and getting paid on time.',
        'intro' => 'Coal mines, power plants, cement and steel plants and big offices hire cars, tippers, water tankers and machines every month. To get this work you need complete vehicle papers, a GST number in most cases, a rate that covers your cost, and a log sheet signed every month.',
        'sections' => [
            ['h' => 'Where the work comes from', 'list' => [
                'Direct tender: government companies publish tenders on their own website and on government tender portals.',
                'Through a contractor: a bigger contractor has the work order and takes vehicles from small owners. This is the easiest start with one or two vehicles.',
                'Private plants and offices: meet the transport or admin department and give your vehicle list and rate.',
            ]],
            ['h' => 'Papers a company usually asks for', 'list' => [
                'RC, insurance, fitness, permit, road tax and PUC of the vehicle',
                'Driver’s licence of the right type, with police verification or medical report if they ask',
                'PAN, GST number, bank account and cancelled cheque',
                'For mines: safety training and safety items such as reverse horn, beacon light and fire extinguisher, as written in their rules',
            ]],
            ['h' => 'How to set the monthly rate', 'p' => ['First add your own cost for one month. Then add your profit. Never copy another owner’s rate without doing this. Example for one car, with diesel paid by the company:'], 'table' => [
                ['Monthly cost', 'Amount'], ['Loan EMI', '₹15,000'], ['Driver', '₹15,000'], ['Insurance, tax and papers', '₹4,000'], ['Service and tyres', '₹4,000'], ['Your profit', '₹7,000'], ['Rate to ask', '₹45,000'],
            ]],
            ['h' => 'Write these things in the work order', 'list' => [
                'Who pays for diesel, toll and the driver',
                'How many km or hours are included, and the rate for extra',
                'What is cut when the vehicle breaks down, and whether you can send another vehicle',
                'Bill dates, and in how many days they will pay',
                'Who signs the log sheet at the site',
                'How many days’ notice is needed to stop the work',
            ]],
            ['h' => 'What one month’s bill looks like', 'p' => ['Rate ₹45,000 for 30 days. The vehicle was broken down for 2 days and ran 300 km extra at ₹10. GST is 5% in this example, and the company cuts 1% TDS:'], 'table' => [
                ['Line', 'Amount'], ['28 days out of 30', '₹42,000'], ['Extra 300 km × ₹10', '₹3,000'], ['Total before GST', '₹45,000'], ['GST 5%', '₹2,250'], ['Bill amount', '₹47,250'], ['TDS 1% on ₹45,000', '− ₹450'], ['You receive', '₹46,800'],
            ]],
            ['h' => 'About TDS', 'p' => [
                'The company usually cuts 1% if the owner is an individual and 2% if it is a firm or company. It applies when one payment is above ₹30,000 or the year’s total is above ₹1 lakh. Since 1 April 2026 this rule is in section 393(1) of the new Income-tax Act; earlier it was 194C.',
                'TDS is not lost money. It is shown against your PAN and you use it in your income tax return. So note it on every bill.',
            ]],
            ['h' => 'Get paid without delay', 'list' => [
                'Get the log sheet signed every month, not after three months.',
                'Send the bill, log sheets and work order copy together.',
                'Keep a list of unpaid bills with the number of days, and call before the due date.',
            ]],
        ],
        'faqs' => [
            ['Can I start with only one vehicle?', 'Yes. Many owners start with one vehicle under a bigger contractor. Ask for a written work order even then.'],
            ['Is a GST number needed?', 'By law it is needed when your yearly income crosses the limit, which is ₹20 lakh for services in most states. But many companies ask for it from everyone, so check first.'],
        ],
    ],
    'vehicle-log-sheet-format' => [
        'title' => 'Vehicle log sheet format, with free PDF', 'updated' => '2027-01-02', 'solution' => 'contract', 'icon' => 'clipboard-check', 'download' => 'vehicle-log-sheet.pdf',
        'description' => 'Simple monthly log sheet format for cars, tippers and machines working in a company. Which columns to keep, common mistakes, and a free PDF to print.',
        'intro' => 'A log sheet shows on which days your vehicle worked, how many km or hours it ran, and who signed for it. The company checks your bill against it. Use one sheet per vehicle per month.',
        'sections' => [
            ['h' => 'Columns every log sheet needs', 'table' => [
                ['Column', 'What to write'], ['Date', 'One line for every day, also for idle days'], ['Start and end meter', 'Km for cars and trucks, hour meter for machines'], ['Total', 'End minus start'], ['Work or place', 'Where the vehicle worked'], ['Status', 'Worked, stood idle or broken down'], ['Diesel', 'Litres, if the company gives it'], ['Signature', 'Driver, and the company’s site in-charge'],
            ]],
            ['h' => 'What goes on top', 'list' => ['Company name and work order number', 'Your business name and mobile number', 'Vehicle number and type', 'Month, or from date and to date', 'Driver’s name']],
            ['h' => 'An example of three days', 'table' => [
                ['Date', 'Start km', 'End km', 'Total', 'Status'], ['1', '42,100', '42,186', '86', 'Worked'], ['2', '42,186', '42,186', '0', 'Stood idle'], ['3', '42,186', '42,290', '104', 'Worked'],
            ]],
            ['h' => 'Mistakes that stop your bill', 'list' => [
                'The end km of one day and the start km of the next day do not match.',
                'Idle days are left blank, so the company counts them as absent.',
                'Signature is taken at the end of the month, when the in-charge has changed or does not remember.',
                'Cutting and overwriting without a signature beside it.',
            ]],
            ['h' => 'Paper or phone?', 'p' => [
                'For one vehicle, paper is fine. Print the free PDF given above and keep it in the vehicle.',
                'With more vehicles, paper gets lost. In AaoChaleTaxi the driver presses one button each day, and at month end the log sheet PDF is ready with a place for the company’s sign and stamp.',
            ]],
        ],
        'faqs' => [
            ['Is there a government format for a log sheet?', 'For a normal contract vehicle the company decides the format. If they give you their own sheet, use that one.'],
            ['How long should I keep old log sheets?', 'Keep them as long as you keep the bill. GST records are kept for 6 years from the due date of that year’s annual return, so do not throw them away early.'],
        ],
    ],
    'start-taxi-business-india' => [
        'title' => 'How to start a taxi business in India', 'updated' => '2027-01-02', 'solution' => 'taxi', 'icon' => 'car-front',
        'description' => 'Start a taxi business step by step: which car to buy, commercial papers and permit, monthly cost and income example, and how to get your first customers.',
        'intro' => 'You can start with one commercial car. You need a yellow number plate, permit, fitness, commercial insurance and a driver with a proper licence. Before buying, work out how many km a month the car must run to cover its EMI and costs.',
        'sections' => [
            ['h' => 'Step 1: decide the work', 'list' => [
                'App taxi (Ola, Uber): work comes quickly, but commission is cut and the rate is not yours.',
                'Outstation and airport: better income per trip, but you have to find customers.',
                'Monthly contract with a company, school or hotel: fixed income every month.',
            ]],
            ['h' => 'Step 2: choose the car by work, not by looks', 'p' => ['For city and airport, a small sedan with CNG costs less per km. For families and outstation, a 7-seater is asked for more often. For a first business, a used car in good condition reduces the EMI, but get it checked by a mechanic and check its papers.']],
            ['h' => 'Step 3: get the papers ready', 'list' => [
                'RC as a commercial vehicle with yellow plate',
                'Permit for your state, or all India tourist permit for other states',
                'Fitness certificate, commercial insurance, PUC and road tax',
                'Speed limiter, location device and panic button as your RTO asks',
                'GST registration when your income crosses the limit, or when your customers need a GST bill',
            ]],
            ['h' => 'Step 4: do the monthly sums', 'p' => ['This is only an example. Put your own numbers in it:'], 'table' => [
                ['For 4,000 km in a month', 'Amount'], ['Income: 4,000 km × ₹13', '₹52,000'], ['Fuel: 4,000 km × ₹4.50', '− ₹18,000'], ['EMI', '− ₹12,000'], ['Driver', '− ₹12,000'], ['Service, tyres, insurance, papers', '− ₹5,000'], ['Left with you', '₹5,000'],
            ]],
            ['h' => 'What the sums tell you', 'p' => ['If you drive yourself, the driver’s ₹12,000 also stays with you. If the car runs only 3,000 km, income falls by ₹13,000 but EMI and salary stay the same, and you make a loss. So the biggest job is to keep the car running.']],
            ['h' => 'Step 5: get the first customers', 'list' => [
                'Put your business on Google Maps with photos and your mobile number.',
                'Give your card to hotels, hospitals, wedding halls and offices nearby.',
                'Send the fare in writing on WhatsApp, with toll and night charge clearly written.',
                'Ask every happy customer for a true Google review.',
            ]],
        ],
        'faqs' => [
            ['Can I run a private white-plate car as a taxi?', 'No. Carrying passengers for money needs a commercial registration and permit. Otherwise you can be fined, and the insurance company can refuse a claim.'],
            ['How much money do I need to start?', 'It depends on the car and loan. Keep the down payment, papers and insurance, and at least three months of EMI ready.'],
        ],
    ],
    'outstation-taxi-fare-calculation' => [
        'title' => 'How to calculate outstation taxi fare', 'updated' => '2027-01-02', 'solution' => 'taxi', 'icon' => 'calculator',
        'description' => 'Outstation taxi fare formula with examples: per km rate, minimum km per day, driver allowance, night charge, toll and GST for round trip and one-way.',
        'intro' => 'Outstation fare = km to be charged × rate per km + driver allowance for each day + toll, parking and state tax + GST. In a round trip there is a minimum km for each day, mostly 250 or 300 km.',
        'sections' => [
            ['h' => 'Which km to charge', 'p' => ['Take the actual km and the minimum km, and charge the bigger one. If the minimum is 250 km a day, a 2-day trip is charged for at least 500 km, even if the car ran only 400.']],
            ['h' => 'Round trip example', 'p' => ['A 2-day trip, 560 km in all, rate ₹12 per km, minimum 250 km a day:'], 'table' => [
                ['Line', 'Amount'], ['560 km × ₹12', '₹6,720'], ['Driver allowance ₹300 × 2 days', '₹600'], ['Total', '₹7,320'], ['GST 5%', '₹366'], ['Fare', '₹7,686'], ['Toll, parking, state tax', 'As per actual receipts'],
            ]],
            ['h' => 'One-way fare', 'p' => [
                'In a one-way trip the car may come back empty. Add the cost of coming back: fuel, toll and the driver’s time. That is why the one-way rate per km is higher than the round trip rate.',
                'If you often get a customer for the way back, you can give a lower one-way fare than others and still earn.',
            ]],
            ['h' => 'Know your lowest rate', 'p' => ['Example: diesel at ₹90 and 18 km per litre is ₹5 per km. Add service and tyres ₹1.50, and driver, EMI and insurance ₹4. Your cost is ₹10.50 per km. Any fare below this is a loss, even if the car looks busy.']],
            ['h' => 'Write these clearly to avoid a fight', 'list' => [
                'From where the km starts: your garage or the customer’s home',
                'Night charge: from what time to what time, and how much',
                'Toll, parking and state tax: included or extra',
                'Waiting and extra km rate',
                'Advance taken, and what happens if the trip is cancelled',
            ]],
        ],
        'faqs' => [
            ['What is driver allowance?', 'It is money for the driver’s food and stay on each outstation day. The amount is decided by you. Tell the customer before the trip.'],
            ['Is a day counted as 24 hours?', 'Most operators count by calendar date, from midnight to midnight. Write on the quotation which way you count.'],
        ],
    ],
    'taxi-gst-bill' => [
        'title' => 'Taxi GST bill: rate, format and example', 'updated' => '2027-01-02', 'solution' => 'taxi', 'icon' => 'receipt',
        'description' => 'How to make a GST bill for taxi and car rental: 5% or 18%, CGST, SGST and IGST, what to write on the bill, reverse charge for companies, with an example.',
        'intro' => 'Most taxi owners charge 5% GST and do not claim input credit on car purchase and expenses. The other option is 18% with full input credit. The 12% option ended on 22 September 2025. For a customer in the same state, write CGST and SGST; for another state, IGST.',
        'sections' => [
            ['h' => 'Who needs GST registration', 'p' => ['Normally, when your income in a year crosses ₹20 lakh (₹10 lakh in some special states). You can also take it earlier by choice, because company customers often ask for a GST bill.']],
            ['h' => '5% or 18%?', 'table' => [
                ['', '5%', '18%'], ['Input credit', 'Not allowed, except for taxi service taken from another operator', 'Allowed'], ['Good for', 'Family customers and small owners', 'Owners whose customers are mostly GST companies'], ['Customer pays', 'Less', 'More, but a company may get credit if the rules allow it'],
            ]],
            ['h' => 'What to write on the bill', 'list' => [
                'Your name, address and GST number',
                'Bill number in one running series, and date',
                'Customer’s name, and GST number if they have one',
                'Service and SAC code (commonly 9964 for a taxi ride and 9966 for a car on rent with driver)',
                'Amount before tax, GST rate, CGST + SGST or IGST, and the total',
                'Place of supply, when the customer is in another state',
                'Your signature or digital signature',
            ]],
            ['h' => 'Example', 'table' => [
                ['Line', 'Amount'], ['Taxi fare', '₹7,320'], ['CGST 2.5%', '₹183'], ['SGST 2.5%', '₹183'], ['Bill amount', '₹7,686'],
            ]],
            ['h' => 'Reverse charge, when the customer is a company', 'p' => ['If you are an individual or a firm on the 5% option, and you give a passenger car on rent with fuel included to a company (Ltd or Pvt Ltd), the company itself may have to pay the GST. Then you do not add GST, and write “Tax payable under reverse charge: Yes” on the bill. Ask the company’s accounts team before the first bill.']],
            ['h' => 'Changed or cancelled bill', 'p' => ['Do not delete or edit a bill after giving it. Make a credit note and then a new bill. Your numbers stay in order and the GST return matches.']],
        ],
        'faqs' => [
            ['Can I give a bill without a GST number?', 'Yes, if you are not registered. Give a normal bill and do not write or collect any GST on it.'],
            ['Is this tax advice?', 'No, this is general information, and GST rules change. Please confirm your own case with a CA.'],
        ],
    ],
    'driver-salary-and-settlement' => [
        'title' => 'How to keep driver salary and cash accounts', 'updated' => '2027-01-02', 'solution' => 'driver', 'icon' => 'person-badge',
        'description' => 'Simple way to settle a taxi driver’s account every month: salary, trip allowance, advance, toll paid by the driver and cash collected, with an example.',
        'intro' => 'Settle the driver’s account with one formula: salary + allowance + money the driver spent for you, minus advance, minus customer cash still with the driver. Write each item on the day it happens, not at the end of the month.',
        'sections' => [
            ['h' => 'Example of one month', 'table' => [
                ['Item', 'Amount'], ['Salary', '₹15,000'], ['Allowance: 6 outstation days × ₹300', '+ ₹1,800'], ['Toll paid by the driver', '+ ₹900'], ['Advance taken', '− ₹4,000'], ['Customer cash still with the driver', '− ₹3,200'], ['To pay the driver', '₹10,500'],
            ]],
            ['h' => 'Three ways to pay a driver', 'list' => [
                'Fixed monthly salary: easy, good for contract and company work.',
                'Share of each trip: the driver tries to get more trips, but the trip account must be clear.',
                'Small salary plus share: many owners find this fair for both.',
            ]],
            ['h' => 'Customer cash: where most fights start', 'p' => ['Cash from the customer is your money in the driver’s pocket. Write it as soon as the trip ends. Ask the driver to hand it over on a fixed day, and note that you got it. A customer who pays by UPI should pay to your UPI ID, not to the driver’s.']],
            ['h' => 'Five rules that keep peace', 'list' => [
                'Decide salary, allowance and holidays in writing on the first day.',
                'Note every advance with date. Both should be able to see it.',
                'Ask for a photo of each toll, parking and fuel receipt.',
                'Settle on the same date every month.',
                'Show the full account to the driver, not only the final amount.',
            ]],
        ],
        'faqs' => [
            ['Can I cut the cost of damage or a traffic fine from salary?', 'Talk about it and write the rule before the driver joins. Labour laws limit what can be cut from wages, so do not cut a big amount without asking an expert.'],
            ['Can the software do this account?', 'Yes. In AaoChaleTaxi the trip allowance, advance, expenses and customer cash come into one page, and the driver can see it on the phone.'],
        ],
    ],
    'taxi-documents-renewal' => [
        'title' => 'Taxi and commercial vehicle papers: when to renew', 'updated' => '2027-01-02', 'solution' => 'fleet', 'icon' => 'folder2-open',
        'description' => 'List of papers for a taxi, truck or bus in India with renewal time: fitness, insurance, permit, PUC, road tax and driving licence. Never miss a date.',
        'intro' => 'A commercial vehicle needs RC, fitness, insurance, permit, PUC and road tax, and the driver needs a valid licence. Fitness is renewed every 2 years until the vehicle is 8 years old, and after that every year. Insurance is renewed every year.',
        'sections' => [
            ['h' => 'Papers and renewal time', 'table' => [
                ['Paper', 'When to renew'], ['Fitness certificate', 'Every 2 years up to 8 years of age, then every year'], ['Insurance', 'Every year'], ['PUC', 'Date is on the certificate, usually 6 months or 1 year'], ['Permit', 'Date is on the permit; the yearly permit fee can be separate'], ['Road tax', 'By quarter, year or one time, as per your state'], ['Driving licence for commercial vehicles', 'Every 5 years'],
            ]],
            ['h' => 'What happens if a date is missed', 'list' => [
                'Fine on the road, and the vehicle can be stopped with customers inside.',
                'The insurance company can refuse or reduce a claim if fitness, permit or licence was not valid.',
                'Companies and mines do not let the vehicle enter, and that day is cut from your bill.',
            ]],
            ['h' => 'Which one to renew first', 'p' => ['Start with the paper which others depend on. The RTO checks insurance, PUC and tax before fitness, and fitness before permit. Also clear old challans, because they can stop the work.']],
            ['h' => 'An easy way to remember', 'list' => [
                'Keep a photo of every paper on your phone and in DigiLocker or mParivahan.',
                'Write all dates in one list, not in separate files.',
                'Start 30 days before. For fitness, keep a day free for the test and a few days for repair.',
                'AaoChaleTaxi reminds you 30, 15, 7 and 1 day before each date.',
            ]],
        ],
        'faqs' => [
            ['Are digital papers accepted?', 'Yes. Papers in DigiLocker and mParivahan are accepted for checking on the road. A normal photo in the gallery may not be.'],
            ['Are the rules the same in all states?', 'Fitness and licence rules are for all India. Road tax and some permit rules are different in each state, so check with your RTO.'],
        ],
    ],
    'reduce-diesel-cost' => [
        'title' => 'How to reduce fuel cost of taxis and trucks', 'updated' => '2027-01-02', 'solution' => 'fleet', 'icon' => 'fuel-pump',
        'description' => 'Practical ways to cut diesel and CNG cost: measure mileage the right way, find fuel theft, correct tyre air, service on time. With an easy calculation.',
        'intro' => 'First measure, then save. Fill the tank full each time, write the litres and the km, and see the mileage of every vehicle. When mileage falls suddenly, the reason is usually tyre air, service, driving style, a different route or theft.',
        'sections' => [
            ['h' => 'The right way to find mileage', 'list' => [
                'Fill the tank full and write the km.',
                'Next time fill it full again. Write the litres and the km.',
                'Mileage = km run between the two fills ÷ litres of the second fill.',
                'Half-filled tanks give a wrong answer. Always compare full to full.',
            ]],
            ['h' => 'How much money is it?', 'p' => ['A car that runs 3,000 km a month, with diesel at ₹90:'], 'table' => [
                ['Mileage', 'Diesel in a month', 'Cost'], ['15 km per litre', '200 litres', '₹18,000'], ['12.5 km per litre', '240 litres', '₹21,600'], ['Loss in a month', '40 litres', '₹3,600'],
            ]],
            ['h' => 'Habits that save fuel', 'list' => [
                'Check tyre air every week, when the tyres are cold.',
                'Change the air filter and engine oil on time.',
                'Do not keep the engine running while waiting.',
                'Speed of 60 to 80 km an hour on the highway uses less fuel than 100.',
                'Plan trips so that the car does not run empty.',
            ]],
            ['h' => 'Signs of fuel theft', 'list' => [
                'One vehicle’s mileage is much lower than the same model on the same route.',
                'The bill shows more litres than the tank can hold.',
                'Fuel is filled many times in small amounts, always in cash.',
                'The mileage becomes better when the driver changes.',
            ]],
            ['h' => 'Talk first', 'p' => ['Show the numbers to the driver calmly and check the vehicle first. Often the reason is a fault, not theft. Some owners give a small reward for good mileage, and it costs less than the fuel saved.']],
        ],
        'faqs' => [
            ['How often should I check mileage?', 'At every full fill. In AaoChaleTaxi it is calculated on its own, and a sudden drop is marked.'],
            ['Does AC use more fuel?', 'Yes, somewhat. But in a taxi the customer’s comfort comes first. Save on tyre air, service and empty running.'],
        ],
    ],
];
