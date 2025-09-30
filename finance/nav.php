<?php
require_once("header.php");
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Simple, framework-free navbar -->
<nav class="kmk-navbar">
  <div class="kmk-nav-inner">
    <!-- Left: Logo -->
    <a class="kmk-brand" href="clients.php" aria-label="Home">
      <img src="../assets/img/logo.jpg" alt="Logo" class="kmk-logo">
    </a>

    <!-- Center: Links -->
     <div class='bg-gray-900'>
    <ul class="kmk-center-links ">
      <li>
        <a href="index.php"
           class="kmk-link <?= $currentPage === 'index.php' ? 'is-active' : '' ?>">
          Dashboard
        </a>
      </li>
      <li>
        <a href="vendor.php"
           class="kmk-link <?= $currentPage === 'vendor.php' ? 'is-active' : '' ?>">
          Vendors
        </a>
      </li>
      <li>
        <a href="clients.php"
           class="kmk-link <?= $currentPage === 'clients.php' ? 'is-active' : '' ?>">
          Clients
        </a>
      </li>
    </ul>
    </div >
  </div>
</nav>

<style>
  /* Container */
  .kmk-navbar{
    background:#ffffff;
    border-bottom:1px solid #e5e7eb;
    position:fixed;      /* make navbar fixed */
    top:0;               /* stick to top */
    left:0;
    width:100%;          /* span full width */
    z-index:1000;        /* stay above content */
  }
  .kmk-nav-inner{
    max-width:1200px;
    margin:0 auto;
    padding:8px 16px;
    position:relative;
    min-height:56px;
  }

  /* Logo left */
  .kmk-brand{
    display:inline-flex;
    align-items:center;
    text-decoration:none;
  }
  .kmk-logo{ height:50px; display:block; }

  /* Centered links */
  .kmk-center-links{
    list-style:none;
    margin:0;
    padding:0;
    position:absolute;
    left:50%;
    top:50%;
    transform:translate(-50%, -50%);
    display:flex;
    gap:24px;
    align-items:center;
    background:var(--nav-dropdown-background-color);;
  }

  .kmk-link{
    text-decoration:none;
    font-weight:500;
    color:#212529;
    padding:6px 10px;
    border-radius:4px;
    transition:color .15s ease, background .15s ease;
  }
  .kmk-link:hover{ color:tomato; }
  .kmk-link.is-active{
    color:tomato;
  
  }

  /* Small screens */
  @media (max-width: 576px){
    .kmk-center-links{
      position:static;
      transform:none;
      justify-content:center;
      margin-top:8px;
    }
    .kmk-nav-inner{ text-align:center; }
    .kmk-brand{ justify-content:center; width:100%; }
  }

  /* Push page content below navbar */
  body {
    margin:0;
    padding-top:60px; /* adjust to navbar height */
  }
</style>
