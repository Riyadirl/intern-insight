<?php
// Demo seed data — realistic companies, internships, quizzes, courses and users
// so the live demo looks alive on first open. Runs once, only on an empty DB.
declare(strict_types=1);

function seed(PDO $pdo): void
{
    $ins = function (string $table, array $row) use ($pdo): int {
        $cols = implode(',', array_keys($row));
        $marks = implode(',', array_fill(0, count($row), '?'));
        $pdo->prepare("INSERT INTO $table ($cols) VALUES ($marks)")
            ->execute(array_values($row));
        return (int)$pdo->lastInsertId();
    };
    $hash = password_hash('demo1234', PASSWORD_DEFAULT);

    $companies = [
        ['Brain Station 23', 'Software', 'Dhaka', 'https://brainstation-23.com', 'One of Bangladesh\'s largest software exporters, building products for clients across three continents.', '#6d28d9', 4.8],
        ['Pathao', 'Ride-sharing & Logistics', 'Dhaka', 'https://pathao.com', 'Super-app for rides, food and parcels — data and product teams ship to millions of users.', '#e11d48', 4.6],
        ['bKash', 'Fintech', 'Dhaka', 'https://bkash.com', 'The country\'s leading mobile financial service, processing billions of taka every day.', '#db2777', 4.7],
        ['ShopUp', 'B2B Commerce', 'Dhaka', 'https://shopup.com.bd', 'Full-stack B2B platform helping small shops source, sell and get credit.', '#0f766e', 4.5],
        ['Grameenphone', 'Telecom', 'Dhaka', 'https://grameenphone.com', 'Largest telecom operator in Bangladesh with a famous young-talent internship program.', '#0284c7', 4.6],
        ['Chaldal', 'E-commerce', 'Dhaka', 'https://chaldal.com', 'Online grocery pioneer — engineering-heavy team, warehouse tech and demand forecasting.', '#16a34a', 4.4],
        ['Sheba.xyz', 'Marketplace', 'Remote', 'https://sheba.xyz', 'Home-services marketplace connecting households with verified service providers.', '#ea580c', 4.3],
        ['Tiger IT', 'Software', 'Dhaka', 'https://tigerit.com', 'Biometrics and large-scale identity systems for governments worldwide.', '#1d4ed8', 4.5],
    ];
    $cid = [];
    foreach ($companies as $c) {
        $cid[] = $ins('companies', ['name'=>$c[0],'industry'=>$c[1],'location'=>$c[2],
            'website'=>$c[3],'about'=>$c[4],'color'=>$c[5],'rating'=>$c[6]]);
    }

    // demo + supporting users
    $mkUser = function ($name,$email,$role,$extra=[]) use ($ins,$hash) {
        return $ins('users', array_merge([
            'name'=>$name,'email'=>$email,'pass_hash'=>$hash,'role'=>$role,'is_demo'=>1,
        ], $extra));
    };
    $admin    = $mkUser('Demo Admin', 'admin@demo.interninsight.app', 'admin',
        ['headline'=>'Platform administrator','location'=>'Dhaka']);
    $employer = $mkUser('Demo Employer', 'employer@demo.interninsight.app', 'employer',
        ['headline'=>'Talent Acquisition, Brain Station 23','location'=>'Dhaka','company_id'=>$cid[0]]);
    $intern   = $mkUser('Demo Intern', 'intern@demo.interninsight.app', 'intern', [
        'headline'=>'CSE final-year student · aspiring full-stack developer','location'=>'Dhaka',
        'bio'=>'Final-year CSE student who loves building web products. Shipped two university projects and a hackathon finalist app.',
        'education'=>'BSc in CSE, United International University (2022–2026)',
        'skills'=>'PHP, JavaScript, React, MySQL, Git, REST APIs',
        'experience'=>'Web Dev Club core member; freelance landing pages for 3 local businesses',
        'preferences'=>'Software internships in Dhaka or remote, stipend preferred']);
    $others = [];
    foreach ([
        ['Arif Chowdhury','arif@example.com','UI/UX design student','Figma, UI Design, Prototyping'],
        ['Nusrat Jahan','nusrat@example.com','Data science enthusiast','Python, SQL, Excel, Tableau'],
        ['Tanvir Ahmed','tanvir@example.com','Marketing student','SEO, Content, Social Media'],
        ['Farhana Islam','farhana@example.com','CSE student, ML focus','Python, Machine Learning, TensorFlow'],
        ['Sabbir Rahman','sabbir@example.com','Business student','Excel, PowerPoint, Research'],
    ] as $o) {
        $others[] = $mkUser($o[0], $o[1], 'intern',
            ['headline'=>$o[2],'location'=>'Dhaka','skills'=>$o[3],
             'education'=>'Undergraduate student, Dhaka']);
    }
    $emp2 = $mkUser('Rashedul Karim', 'rashed@pathao.example', 'employer',
        ['headline'=>'HR Business Partner, Pathao','location'=>'Dhaka','company_id'=>$cid[1]]);

    $jobs = [
        [$cid[0],$employer,'Software Engineering Intern','Engineering','Dhaka','Hybrid',15000,'PHP, JavaScript, MySQL, Git','Join a product squad shipping features used by enterprise clients. You will pair with senior engineers, own small features end-to-end and present in sprint demos.','Final-year CSE or recent graduate. Comfortable with one web stack and Git. Portfolio or GitHub link required.'],
        [$cid[0],$employer,'QA Automation Intern','Engineering','Dhaka','On-site',12000,'Selenium, JavaScript, Testing','Build automated regression suites for a fintech platform and learn CI pipelines from our SDET team.','Basic JavaScript, curiosity about breaking things politely.'],
        [$cid[1],$emp2,'Data Analyst Intern','Data','Dhaka','Hybrid',18000,'SQL, Python, Excel','Analyse rider and order data, build dashboards for ops leadership, and present one insight project at the end of the term.','Strong SQL, spreadsheet fluency, clear communication.'],
        [$cid[2],$employer,'Product Management Intern','Product','Dhaka','On-site',20000,'Product, Research, Figma','Shadow PMs on agent-app features: user interviews, PRDs, funnel analysis and launch checklists.','Business/CS students with product curiosity and structured thinking.'],
        [$cid[3],$employer,'UI/UX Design Intern','Design','Remote','Remote',14000,'Figma, UI Design, Prototyping','Design flows for small-shop owners — low-literacy-first UX, design system work, usability tests in real bazaars.','Figma portfolio with at least 2 case studies.'],
        [$cid[4],$employer,'HR & Talent Intern','Human Resources','Dhaka','On-site',10000,'Recruitment, Communication','Run campus hiring drives, screen CVs and coordinate the summer intern cohort experience.','People person, organised, fluent Bangla + English.'],
        [$cid[5],$employer,'Backend Engineering Intern','Engineering','Dhaka','Hybrid',16000,'Python, PostgreSQL, APIs','Work on demand-forecasting services and warehouse tooling with a very engineering-heavy team.','Python fundamentals, one backend project, SQL basics.'],
        [$cid[6],$employer,'Digital Marketing Intern','Marketing','Remote','Remote',8000,'SEO, Content, Social Media','Own a content calendar, run small paid experiments and report weekly on what actually moved bookings.','Writing samples + basic analytics.'],
        [$cid[7],$employer,'Machine Learning Intern','Data','Dhaka','On-site',22000,'Python, Machine Learning, TensorFlow','Prototype face-matching improvements with our biometrics research team. Publication support for strong work.','ML coursework, PyTorch/TensorFlow, linear algebra.'],
        [$cid[2],$employer,'Cybersecurity Intern','Engineering','Dhaka','On-site',18000,'Security, Networking, Linux','Rotate through SOC monitoring, vulnerability scans and secure-SDLC reviews in a regulated fintech.','Networking basics, Linux comfort, security certifications a plus.'],
        [$cid[1],$emp2,'Operations Intern','Operations','Chattogram','On-site',9000,'Excel, Logistics, Communication','Support hub operations in Chattogram: rider onboarding, SLA tracking and process fixes.','Excel fluency, field-work mindset.'],
        [$cid[3],$employer,'Business Development Intern','Business','Dhaka','Hybrid',11000,'Sales, Research, PowerPoint','Map new retail clusters, pitch ShopUp to shop owners and track conversion in CRM.','Confident communicator, target-driven.'],
    ];
    $jid = [];
    foreach ($jobs as $i => $j) {
        $jid[] = $ins('jobs', ['company_id'=>$j[0],'employer_id'=>$j[1],'title'=>$j[2],
            'category'=>$j[3],'location'=>$j[4],'type'=>$j[5],'stipend'=>$j[6],
            'skills'=>$j[7],'description'=>$j[8],'requirements'=>$j[9],
            'deadline'=>date('Y-m-d', strtotime('+' . (14 + $i * 3) . ' days')),
            'views'=>120 + $i * 47]);
    }

    // applications across the pipeline
    $apps = [
        [$jid[0],$intern,'shortlisted',83],[$jid[6],$intern,'applied',null],
        [$jid[2],$intern,'interview',92],
        [$jid[0],$others[0],'applied',75],[$jid[4],$others[0],'offered',100],
        [$jid[2],$others[1],'shortlisted',88],[$jid[8],$others[3],'interview',95],
        [$jid[7],$others[2],'applied',null],[$jid[11],$others[4],'rejected',58],
        [$jid[0],$others[3],'applied',79],[$jid[1],$others[4],'shortlisted',81],
    ];
    foreach ($apps as $a) {
        $ins('applications', ['job_id'=>$a[0],'user_id'=>$a[1],'status'=>$a[2],
            'quiz_score'=>$a[3],
            'cover'=>'I am excited about this role because it matches my skills and career goals. I have attached my profile, projects and quiz results for your review.']);
    }
    $ins('saved_jobs', ['user_id'=>$intern,'job_id'=>$jid[8]]);
    $ins('saved_jobs', ['user_id'=>$intern,'job_id'=>$jid[3]]);
    $ins('saved_searches', ['user_id'=>$intern,'label'=>'Engineering · Dhaka',
        'query'=>'category=Engineering&location=Dhaka']);

    $quizzes = [
        ['Web Development Fundamentals','Engineering','HTML, CSS, JavaScript and HTTP basics every web intern should know.',10,[
            ['Which HTTP status code means "Created"?',['200','201','301','404'],1],
            ['What does CSS stand for?',['Computer Styled Sections','Cascading Style Sheets','Creative Style System','Colorful Style Sheets'],1],
            ['Which tag creates a hyperlink?',['<link>','<href>','<a>','<url>'],2],
            ['In JavaScript, which keyword declares a block-scoped variable?',['var','let','dim','static'],1],
            ['Which method sends form data in the request body?',['GET','HEAD','POST','OPTIONS'],2],
            ['What is the correct way to comment in CSS?',['// comment','<!-- comment -->','/* comment */','# comment'],2],
            ['Which SQL clause filters grouped results?',['WHERE','HAVING','ORDER BY','LIMIT'],1],
            ['Git command to create a new branch and switch to it?',['git branch -new','git checkout -b','git switch create','git make branch'],1],
        ]],
        ['Data & SQL Essentials','Data','Queries, joins and the analyst toolkit.',10,[
            ['Which SQL keyword removes duplicate rows?',['UNIQUE','DISTINCT','ONLY','SINGLE'],1],
            ['A LEFT JOIN returns…',['Only matching rows','All left rows + matches','All right rows','Cartesian product'],1],
            ['Which function counts rows in SQL?',['SUM()','COUNT()','TOTAL()','ROWS()'],1],
            ['In Excel, VLOOKUP searches in…',['Any column','The first column of the range','The last column','Headers only'],1],
            ['Which chart best shows trend over time?',['Pie','Line','Scatter only','Donut'],1],
            ['What does a p-value below 0.05 usually suggest?',['No effect','Statistically significant','Data error','Perfect correlation'],1],
        ]],
        ['UI/UX Design Basics','Design','Principles behind interfaces people love.',8,[
            ['What is "white space" in design?',['Empty unused area','Breathing room that aids readability','A bug','Background color'],1],
            ['Which principle groups related items closely?',['Contrast','Proximity','Repetition','Alignment only'],1],
            ['A wireframe is…',['Final visual design','Low-fidelity layout sketch','Code prototype','Brand logo'],1],
            ['WCAG contrast ratio for normal text (AA) is at least…',['2:1','3:1','4.5:1','10:1'],2],
            ['Primary purpose of a design system?',['Decoration','Consistency + speed','More files','Bigger teams'],1],
            ['Which research method observes real users doing tasks?',['Survey','Usability testing','A/B pricing','SEO audit'],1],
        ]],
        ['Marketing & Business IQ','Marketing','Funnels, metrics and growth thinking.',8,[
            ['CTR stands for…',['Click-Through Rate','Cost To Reach','Customer Total Revenue','Content Traffic Ratio'],0],
            ['Top of the marketing funnel is about…',['Closing sales','Awareness','Retention','Refunds'],1],
            ['CAC means…',['Customer Acquisition Cost','Content Ad Campaign','Click And Convert','Core Audience Count'],0],
            ['Which is a vanity metric if alone?',['Revenue','Page likes','Conversion rate','Churn'],1],
            ['SEO primarily improves…',['Paid ads','Organic search visibility','Email delivery','App size'],1],
            ['A/B testing compares…',['Two teams','Two variants to see which performs better','Two budgets','Two logos only'],1],
        ]],
    ];
    $quizIds = [];
    foreach ($quizzes as $quiz) {
        $qid = $ins('quizzes', ['title'=>$quiz[0],'category'=>$quiz[1],
            'description'=>$quiz[2],'duration_min'=>$quiz[3]]);
        $quizIds[] = $qid;
        foreach ($quiz[4] as $qq) {
            $ins('questions', ['quiz_id'=>$qid,'question'=>$qq[0],
                'options'=>json_encode($qq[1]),'correct'=>$qq[2]]);
        }
    }
    foreach ([[$intern,$quizIds[0],7,8],[$intern,$quizIds[1],5,6],[$others[0],$quizIds[2],6,6],
              [$others[1],$quizIds[1],5,6],[$others[3],$quizIds[0],6,8]] as $at) {
        $ins('quiz_attempts', ['user_id'=>$at[0],'quiz_id'=>$at[1],'score'=>$at[2],'total'=>$at[3]]);
    }

    $courses = [
        ['Full-Stack Web Development Bootcamp','Engineering','Beginner',48,'6 weeks','HTML to deployment: build and ship three portfolio projects with PHP, JavaScript and MySQL.','Engr. Mahmudul Hasan',4.9],
        ['SQL for Data Analysts','Data','Beginner',32,'4 weeks','Joins, window functions and dashboard-ready queries with real business datasets.','Sharmin Akter',4.8],
        ['UI/UX Design with Figma','Design','Beginner',36,'5 weeks','Research, wireframes, design systems and a portfolio-ready case study.','Raihan Kabir',4.9],
        ['Digital Marketing Foundations','Marketing','Beginner',28,'4 weeks','SEO, paid social, content funnels and analytics that hiring managers actually ask about.','Priya Das',4.7],
        ['Machine Learning with Python','Data','Intermediate',44,'8 weeks','Regression to neural nets, model evaluation and one end-to-end capstone.','Dr. Tanmoy Sarker',4.8],
        ['Interview & CV Masterclass','Career','All levels',16,'2 weeks','CV teardown, STAR stories, mock interviews and salary/stipend negotiation.','Career Services Team',4.9],
    ];
    $courseIds = [];
    foreach ($courses as $c) {
        $courseIds[] = $ins('courses', ['title'=>$c[0],'category'=>$c[1],'level'=>$c[2],
            'lessons'=>$c[3],'duration'=>$c[4],'description'=>$c[5],
            'instructor'=>$c[6],'rating'=>$c[7]]);
    }
    foreach ([[$intern,$courseIds[0],65],[$intern,$courseIds[5],30],
              [$others[1],$courseIds[1],80],[$others[0],$courseIds[2],45]] as $en) {
        $ins('enrollments', ['user_id'=>$en[0],'course_id'=>$en[1],'progress'=>$en[2]]);
    }

    $lectures = [
        ['Cracking Your First Tech Internship','Nabila Rahman, Engineering Manager','Career','+5 days','What hiring managers screen for, how to talk about student projects, and live CV reviews.',200],
        ['Data Careers in Bangladesh: 2026 Outlook','Imran Hossain, Head of Data','Data','+9 days','Roles, salaries, tools and the portfolio projects that get interviews.',150],
        ['Designing for the Next Billion Users','Farid Ahmed, Product Designer','Design','+13 days','Low-literacy-first UX lessons from building for small shops and first-time smartphone users.',120],
        ['From Intern to Full-Time: Conversion Playbook','HR Leaders Panel','Career','+18 days','Three HR heads share exactly what turns a 3-month internship into a job offer.',300],
    ];
    $lecIds = [];
    foreach ($lectures as $l) {
        $lecIds[] = $ins('lectures', ['title'=>$l[0],'speaker'=>$l[1],'topic'=>$l[2],
            'starts_at'=>date('Y-m-d 18:00:00', strtotime($l[3])),
            'description'=>$l[4],'seats'=>$l[5]]);
    }
    $ins('lecture_enrollments', ['user_id'=>$intern,'lecture_id'=>$lecIds[0]]);

    $articles = [
        ['How to Write a CV That Survives the 6-Second Scan','Career','Recruiters spend seconds on the first pass. Lead with impact bullets, quantify everything you can, mirror the job circular keywords honestly, and keep it to one page as a student. Your projects section is your experience — describe what you built, the stack, and what changed because of it.','Career Services Team'],
        ['Skill Quizzes: Your Shortcut Past the CV Pile','Guides','When 400 students apply for 5 seats, a verified quiz score is a signal employers trust. Take the category quiz before applying, retake after studying weak topics, and let your best score travel with your application.','Intern Insight Editorial'],
        ['Remote Internships: How to Stand Out From Your Bedroom','Career','Over-communicate in writing, ship small things daily, keep your camera on, and ask questions in public channels. Remote managers promote the intern they can see working — make your progress visible.','Nabila Rahman'],
        ['Stipend Negotiation for Students (Yes, You Can)','Guides','Research the market range, anchor on value not need, and negotiate the whole package: stipend, mentorship, conversion path, certificate. Polite, prepared and brief beats silent acceptance.','Priya Das'],
    ];
    foreach ($articles as $a) {
        $ins('articles', ['title'=>$a[0],'category'=>$a[1],'body'=>$a[2],'author'=>$a[3]]);
    }

    $ins('resumes', ['user_id'=>$intern,'title'=>'Full-Stack Developer Intern',
        'summary'=>'Final-year CSE student building web products with PHP, JavaScript and MySQL. Hackathon finalist, web-dev club core member, hungry for a product team that ships.',
        'education'=>'BSc in CSE — United International University (2022–2026), CGPA 3.72',
        'experience'=>"Web Development Club, UIU — Core Member (2024–present)\nFreelance web developer — 3 client landing pages (2024)",
        'skills'=>'PHP, JavaScript, React, MySQL, Git, REST APIs, Figma basics',
        'projects'=>"Intern Insight — internship platform with quizzes and application pipeline\nCampus Eats — canteen ordering system with live order tracking"]);
    $ins('counseling', ['user_id'=>$intern,'topic'=>'Choosing between two internship offers',
        'message'=>'I have a software offer and a data offer. I like both — how do I decide which sets up my career better?',
        'status'=>'pending']);
    $ins('feedback', ['user_id'=>$others[0],'target_type'=>'company','target_id'=>$cid[0],
        'rating'=>5,'comment'=>'Mentors actually review your code. Best internship experience among my friends.']);
    $ins('feedback', ['user_id'=>$others[1],'target_type'=>'course','target_id'=>$courseIds[1],
        'rating'=>5,'comment'=>'Window functions finally clicked. The exercises use real business data.']);
}
