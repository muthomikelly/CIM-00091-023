<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>GK'S Clinic - Hospital Management</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f4f4f4;margin:0;padding:0}
.container{max-width:1500px;margin:50px auto;padding:20px;border-radius:8px;color:#000;background:#fff}
header.navbar{display:flex;align-items:center;justify-content:space-between;background:#2e7d32;padding:10px;border-radius:6px;color:white}
header.navbar a{color:white;text-decoration:none;margin:0 5px}
.hidden{display:none}
input,select,textarea,button{display:block;width:100%;padding:8px;margin:8px 0;border-radius:6px;border:1px solid #ccc}
button{background:#2e7d32;color:#fff;border:none;cursor:pointer}
table{width:100%;border-collapse:collapse;margin-top:10px;background:#fff}
th,td{padding:8px;border:1px solid #ddd;color:#000}
.doctor-present{color:green;font-weight:700}
.doctor-absent{color:red;font-weight:700}
.success{color:green}
.alert{color:#b71c1c;white-space:pre-line;}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:720px){.two-col{grid-template-columns:1fr}}
</style>
</head>
<body>

<div class="container" id="auth-container">
  <header class="navbar">
    <div>GK'S CLINIC</div>
    <nav>
      <a href="#" onclick="showSection('about-section')">About</a> |
      <a href="#" onclick="showSection('services-section')">Services</a>
    </nav>
  </header>

  <section id="about-section" class="hidden">
    <h2>About Us</h2>
    <p>GK's Clinic is a modern healthcare facility. Contact: 0756651581 or 0718219840</p>
  </section>

  <section id="services-section" class="hidden">
    <h2>Services</h2>
    <ul>
      <li>General Consultation</li>
      <li>In-House Pharmacy</li>
      <li>Patient Records</li>
      <li>Appointment & Medicine Reminders</li>
      <li>Emergency Support</li>
    </ul>
  </section>

  <div id="login-form">
    <h3>Login</h3>
    <input id="login-username" placeholder="Username">
    <input id="login-password" type="password" placeholder="Password">
    <button onclick="login()">Login</button>
    <p>Don't have account? <a href="#" onclick="toggleAuth()">Register</a></p>
    <p id="login-error" class="alert"></p>
  </div>

  <div id="register-form" class="hidden">
    <h3>Register</h3>
    <input id="reg-username" placeholder="Username">
    <input id="reg-password" type="password" placeholder="Password">
    <input id="reg-email" placeholder="Email">
    <input id="reg-phone" placeholder="Phone (optional)">
    <button onclick="register()">Create account</button>
    <p>Already have an account? <a href="#" onclick="toggleAuth()">Login</a></p>
    <p id="register-error" class="alert"></p>
  </div>
</div>

<div class="container hidden" id="dashboard">
  <div style="display:flex;justify-content:space-between;align-items:center">
    <h2>Dashboard</h2>
    <button onclick="logout()">Logout</button>
  </div>

  <div class="two-col">
    <div>
      <h3>Register Patient</h3>
      <input id="patient-name" placeholder="Full name">
      <input id="patient-age" type="number" placeholder="Age">
      <select id="patient-gender">
        <option value="">Gender</option>
        <option value="M">Male</option>
        <option value="F">Female</option>
        <option value="O">Other</option>
      </select>
      <textarea id="patient-illness" placeholder="Illness"></textarea>
      <input id="patient-date" type="date">
      <input id="patient-time" type="time">
      <button onclick="registerPatient()">Register Patient</button>
      <p id="patient-message" class="success"></p>

      <h4>Search Patients</h4>
      <input id="patient-search" placeholder="Search">
      <button onclick="searchPatients()">Search</button>
      <ul id="patient-results"></ul>

      <h4>All Patients</h4>
      <table>
        <thead>
          <tr>
            <th>Name</th><th>Age</th><th>Gender</th><th>Illness</th><th>Appointment</th><th>Action</th>
          </tr>
        </thead>
        <tbody id="patient-table"></tbody>
      </table>
    </div>

    <div>
      <h3>Store Inventory</h3>
      <table>
        <thead><tr><th>Medicine</th><th>Expiry</th><th>Qty</th><th>Status</th></tr></thead>
        <tbody id="medicine-table"></tbody>
      </table>
      <div id="store-alerts" class="alert"></div>

      <h4>Add / Update Medicine</h4>
      <input id="med-name" placeholder="Medicine">
      <input id="med-expiry" type="date">
      <input id="med-quantity" type="number" placeholder="Quantity">
      <button onclick="addMedicine()">Update</button>
      <p id="med-message" class="success"></p>

      <hr>
      <h3>Doctors</h3>
      <input id="search-illness" placeholder="Search by illness or specialty" oninput="filterDoctors()">
      <table>
        <thead><tr><th>Name</th><th>Specialty</th><th>Available</th><th>Days</th></tr></thead>
        <tbody id="doctor-table"></tbody>
      </table>

      <h4>Add Doctor</h4>
      <input id="doc-name" placeholder="Doctor name">
      <input id="doc-specialty" placeholder="Specialty">
      <input id="doc-illness" placeholder="Illness treated">
      <div style="display:flex;flex-wrap:wrap;gap:6px;margin:6px 0">
        <label><input class="doc-day" type="checkbox" value="Monday">Mon</label>
        <label><input class="doc-day" type="checkbox" value="Tuesday">Tue</label>
        <label><input class="doc-day" type="checkbox" value="Wednesday">Wed</label>
        <label><input class="doc-day" type="checkbox" value="Thursday">Thu</label>
        <label><input class="doc-day" type="checkbox" value="Friday">Fri</label>
        <label><input class="doc-day" type="checkbox" value="Saturday">Sat</label>
        <label><input class="doc-day" type="checkbox" value="Sunday">Sun</label>
      </div>
      <button onclick="submitDoctor()">Save Doctor</button>
      <p id="doc-message" class="success"></p>
    </div>
  </div>

  <p id="reminder-message" class="alert"></p>
</div>

<script>
const API_BASE=''; // adjust if needed

function showSection(id){document.getElementById('about-section').classList.add('hidden');document.getElementById('services-section').classList.add('hidden');if(id)document.getElementById(id).classList.remove('hidden');}
function toggleAuth(){document.getElementById('login-form').classList.toggle('hidden');document.getElementById('register-form').classList.toggle('hidden');document.getElementById('login-error').innerText='';document.getElementById('register-error').innerText='';}

async function login(){const u=document.getElementById('login-username').value.trim();const p=document.getElementById('login-password').value;if(!u||!p){document.getElementById('login-error').innerText='Enter credentials';return;}const fd=new FormData();fd.append('action','login');fd.append('username',u);fd.append('password',p);const r=await fetch(API_BASE+'auth.php',{method:'POST',body:fd});const j=await r.json();if(j.status==='success'){openDashboard();}else{document.getElementById('login-error').innerText=j.message||'Login failed';}}
async function register(){const u=document.getElementById('reg-username').value.trim();const p=document.getElementById('reg-password').value;const e=document.getElementById('reg-email').value.trim();const ph=document.getElementById('reg-phone').value.trim();const fd=new FormData();fd.append('action','register');fd.append('username',u);fd.append('password',p);fd.append('email',e);fd.append('phone',ph);const r=await fetch(API_BASE+'auth.php',{method:'POST',body:fd});const j=await r.json();if(j.status==='success'){alert('Registered. Login.');toggleAuth();}else{document.getElementById('register-error').innerText=j.message||'Error';}}
async function logout(){const fd=new FormData();fd.append('action','logout');await fetch(API_BASE+'auth.php',{method:'POST',body:fd});document.getElementById('dashboard').classList.add('hidden');document.getElementById('auth-container').classList.remove('hidden');}

function openDashboard(){document.getElementById('auth-container').classList.add('hidden');document.getElementById('dashboard').classList.remove('hidden');renderAll(); setInterval(fetchReminders,30000);}
async function fetchReminders(){const r=await fetch(API_BASE+'reminders.php?action=list');const j=await r.json();if(j.status==='success' && j.data.length>0){let msg='';j.data.forEach(rem=>{msg+=`🔔 ${rem.patient_name}: ${rem.message} (${rem.send_at})\n`;});document.getElementById('reminder-message').innerText=msg;}}

async function registerPatient(){const name=document.getElementById('patient-name').value.trim();const age=document.getElementById('patient-age').value;const gender=document.getElementById('patient-gender').value;const illness=document.getElementById('patient-illness').value.trim();const date=document.getElementById('patient-date').value;const time=document.getElementById('patient-time').value;if(!name||!age||!gender||!date||!time){document.getElementById('patient-message').innerText='Fill all fields';return;}const fd=new FormData();fd.append('action','add');fd.append('name',name);fd.append('age',age);fd.append('gender',gender);fd.append('illness',illness);fd.append('date',date);fd.append('time',time);const r=await fetch(API_BASE+'patients.php',{method:'POST',body:fd});const j=await r.json();if(j.status==='success'){document.getElementById('patient-message').innerText=`Patient ${name} registered`;document.getElementById('patient-name').value='';document.getElementById('patient-age').value='';document.getElementById('patient-gender').value='';document.getElementById('patient-illness').value='';document.getElementById('patient-date').value='';document.getElementById('patient-time').value='';renderPatients();}else{document.getElementById('patient-message').innerText=j.message||'Error';}}

function renderAll(){renderPatients();renderMedicines();renderDoctors();}

</script>
</body>
</html>
