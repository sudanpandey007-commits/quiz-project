<?php
/**
 * QuizForge — Nepal Knowledge Hub
 * Main entry-point: serves the SPA shell.
 * All data is fetched from /api/index.php via fetch().
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Quick count for landing stats
try {
    $db = getDB();
    $qCount = (int)$db->query('SELECT COUNT(*) FROM questions')->fetchColumn();
} catch (Throwable) {
    $qCount = 100;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QuizForge — Nepal Knowledge Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --indigo:#3B4FCC; --indigo-dark:#2A3BA8; --indigo-light:#6172E0;
  --coral:#E05A3A; --coral-light:#F07050; --coral-dark:#C04020;
  --slate:#1C2B3A; --slate2:#2D3F52; --slate3:#3D5268;
  --bg:#F7F5F2; --bg2:#EEE9E3; --bg3:#E5DFD7;
  --white:#FFFFFF; --gray:#8A9BAD; --gray2:#6B7F93;
  --green:#1E9E6B; --green-dark:#167A52; --red-wrong:#C93030;
  --surface:#FFFFFF; --card:#FFFFFF; --card2:#F7F5F2;
  --border:rgba(28,43,58,0.10); --border2:rgba(28,43,58,0.18);
  --text:#1C2B3A; --text-muted:#6B7F93;
  --shadow:0 2px 16px rgba(28,43,58,0.10);
  --shadow2:0 8px 40px rgba(28,43,58,0.14);
  --shadow3:0 2px 8px rgba(28,43,58,0.07);
  --radius:16px; --radius-sm:10px;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden}

/* SCREENS */
.screen{display:none;min-height:100vh;position:relative;z-index:1}
.screen.active{display:flex;flex-direction:column}

/* LANDING */
#screen-landing{align-items:center;justify-content:center;background:var(--bg)}
.landing-inner{text-align:center;padding:60px 24px;max-width:680px}
.brand-badge{display:inline-flex;align-items:center;gap:10px;background:rgba(59,79,204,0.08);border:1px solid rgba(59,79,204,0.20);border-radius:40px;padding:7px 20px;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--indigo);margin-bottom:28px}
.brand-dot{width:7px;height:7px;background:var(--coral);border-radius:50%}
.landing-title{font-family:'Playfair Display',serif;font-size:clamp(54px,9vw,96px);font-weight:700;line-height:1.0;letter-spacing:-.02em;margin-bottom:16px;color:var(--slate)}
.landing-title .grad{color:var(--indigo);font-style:italic}
.landing-sub{font-size:19px;color:var(--text-muted);line-height:1.7;margin-bottom:32px;font-weight:400;max-width:480px;margin-left:auto;margin-right:auto}
.landing-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:56px}
.landing-stats{display:flex;gap:40px;justify-content:center;flex-wrap:wrap;border-top:1px solid var(--border);padding-top:36px}
.lstat{text-align:center}
.lstat-num{font-family:'Playfair Display',serif;font-size:34px;font-weight:700;color:var(--slate);margin-bottom:4px}
.lstat-num span{color:var(--indigo)}
.lstat-label{font-size:13px;color:var(--text-muted);font-weight:600;letter-spacing:.05em;text-transform:uppercase}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:8px;padding:14px 28px;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;letter-spacing:.01em;cursor:pointer;border:none;text-decoration:none;white-space:nowrap;position:relative;transition:all .18s}
.btn-primary{background:var(--indigo);color:#fff;box-shadow:0 2px 12px rgba(59,79,204,0.30)}
.btn-primary:hover{background:var(--indigo-dark)}
.btn-secondary{background:var(--white);color:var(--text);border:1.5px solid var(--border2)}
.btn-secondary:hover{border-color:var(--indigo);color:var(--indigo)}
.btn-gold{background:var(--coral);color:#fff;box-shadow:0 2px 12px rgba(224,90,58,0.30)}
.btn-gold:hover{background:var(--coral-dark)}
.btn-ghost{background:transparent;color:var(--text-muted);border:1.5px solid var(--border);padding:10px 20px;font-size:13px}
.btn-ghost:hover{background:var(--bg2);color:var(--text)}
.btn-green{background:var(--green);color:#fff;box-shadow:0 2px 10px rgba(30,158,107,0.28)}
.btn-green:hover{background:var(--green-dark)}
.btn-danger{background:var(--red-wrong);color:#fff}
.btn-danger:hover{background:#A02020}
.btn-purple{background:#6C3AB0;color:#fff;box-shadow:0 2px 10px rgba(108,58,176,0.28)}
.btn-purple:hover{background:#562E90}
.btn-sm{padding:7px 14px;font-size:12px;border-radius:8px}
.btn-xs{padding:4px 10px;font-size:11px;border-radius:6px}

/* AUTH */
#screen-login,#screen-register,#screen-adminlogin{align-items:center;justify-content:center;background:var(--bg)}
.auth-card{background:var(--white);border:1px solid var(--border);border-radius:20px;padding:48px 44px;width:100%;max-width:440px;box-shadow:var(--shadow2)}
.auth-icon{width:52px;height:52px;border-radius:14px;background:rgba(59,79,204,0.08);border:1px solid rgba(59,79,204,0.15);display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:18px}
.auth-card h2{font-family:'Playfair Display',serif;font-size:30px;font-weight:700;margin-bottom:6px;color:var(--slate)}
.auth-card>p{color:var(--text-muted);font-size:15px;margin-bottom:28px;line-height:1.6}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--text-muted);margin-bottom:7px}
.form-group input,.form-group select,.form-group textarea{width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;padding:13px 15px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;color:var(--text);outline:none}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--indigo);background:#fff;box-shadow:0 0 0 3px rgba(59,79,204,0.10)}
.auth-footer{text-align:center;margin-top:20px;font-size:13px;color:var(--text-muted)}
.auth-footer a{color:var(--indigo);cursor:pointer;text-decoration:none;font-weight:600}
.auth-footer a:hover{text-decoration:underline}

/* TOPNAV */
.topnav{display:flex;align-items:center;justify-content:space-between;padding:14px 28px;background:var(--white);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100}
.topnav-brand{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--slate)}
.topnav-brand span{color:var(--indigo)}
.topnav-right{display:flex;align-items:center;gap:12px}
.user-chip{display:flex;align-items:center;gap:8px;background:var(--bg);border:1px solid var(--border);border-radius:30px;padding:5px 14px 5px 5px;font-size:13px;font-weight:500}
.user-avatar{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--indigo),var(--coral));display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0}

/* CATEGORIES */
#screen-categories{background:var(--bg)}
.categories-wrap{max-width:720px;width:100%;text-align:center}
.categories-title{font-family:'Playfair Display',serif;font-size:36px;font-weight:700;color:var(--slate);margin-bottom:10px}
.categories-sub{color:var(--text-muted);font-size:16px;margin-bottom:32px;line-height:1.6}
.cat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:28px}
.cat-card{background:var(--white);border:2px solid var(--border);border-radius:16px;padding:24px 18px;cursor:pointer;transition:all .2s;text-align:center}
.cat-card:hover{border-color:var(--indigo);box-shadow:var(--shadow)}
.cat-card.selected{border-color:var(--indigo);background:rgba(59,79,204,0.04);box-shadow:0 0 0 3px rgba(59,79,204,0.12)}
.cat-icon{font-size:32px;margin-bottom:10px}
.cat-name{font-size:14px;font-weight:700;color:var(--slate);margin-bottom:6px}
.cat-count{font-size:12px;color:var(--text-muted)}
.difficulty-row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:28px}
.diff-btn{padding:9px 20px;border-radius:20px;border:1.5px solid var(--border);background:var(--white);font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:600;cursor:pointer;color:var(--text-muted);transition:all .18s}
.diff-btn:hover{border-color:var(--indigo);color:var(--indigo)}
.diff-btn.active{background:var(--indigo);color:#fff;border-color:var(--indigo)}

/* QUIZ */
#screen-quiz{background:var(--bg)}
.quiz-wrap{max-width:640px;width:100%;padding:28px 0}
.quiz-topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.quiz-progress-bar{height:6px;background:var(--bg3);border-radius:4px;margin-bottom:24px;overflow:hidden}
.quiz-progress-fill{height:100%;background:var(--indigo);border-radius:4px;transition:width .4s}
.q-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(59,79,204,0.08);border:1px solid rgba(59,79,204,0.18);border-radius:20px;padding:5px 14px;font-size:11px;font-weight:700;color:var(--indigo);letter-spacing:.05em;text-transform:uppercase;margin-bottom:18px}
.q-text{font-family:'Playfair Display',serif;font-size:clamp(18px,3vw,26px);font-weight:600;color:var(--slate);line-height:1.5;margin-bottom:28px}
.options-list{display:flex;flex-direction:column;gap:10px;margin-bottom:20px}
.option-btn{display:flex;align-items:center;gap:14px;padding:16px 20px;background:var(--white);border:2px solid var(--border);border-radius:14px;cursor:pointer;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;color:var(--text);font-weight:500;text-align:left;transition:all .18s}
.option-btn:hover:not(:disabled){border-color:var(--indigo);background:rgba(59,79,204,0.03)}
.option-btn:disabled{cursor:default}
.option-btn.correct{background:rgba(30,158,107,0.08);border-color:var(--green);color:var(--green)}
.option-btn.wrong{background:rgba(201,48,48,0.07);border-color:var(--red-wrong);color:var(--red-wrong)}
.option-btn.selected{border-color:var(--indigo)}
.option-label{min-width:28px;height:28px;border-radius:8px;background:var(--bg2);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:var(--text-muted);flex-shrink:0}
.option-btn.correct .option-label{background:rgba(30,158,107,0.15);color:var(--green)}
.option-btn.wrong .option-label{background:rgba(201,48,48,0.12);color:var(--red-wrong)}
.feedback-box{padding:14px 18px;border-radius:12px;font-size:14px;line-height:1.6;margin-bottom:16px;display:none}
.feedback-box.correct{background:rgba(30,158,107,0.09);border:1px solid rgba(30,158,107,0.22);color:var(--green-dark)}
.feedback-box.wrong{background:rgba(201,48,48,0.08);border:1px solid rgba(201,48,48,0.20);color:var(--red-wrong)}

/* TIMER */
.timer-ring{position:relative;width:60px;height:60px;flex-shrink:0}
.timer-ring svg{transform:rotate(-90deg)}
.timer-text{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:var(--slate)}
.timer-danger{color:var(--red-wrong)!important}
@keyframes timerPulse{0%,100%{transform:translate(-50%,-50%) scale(1)}50%{transform:translate(-50%,-50%) scale(1.15)}}
.live-score{font-size:13px;font-weight:700;color:var(--indigo);background:rgba(59,79,204,0.08);border:1px solid rgba(59,79,204,0.18);border-radius:20px;padding:5px 14px}

/* RESULT */
#screen-result{background:var(--bg);align-items:center;justify-content:center}
.result-card{background:var(--white);border:1px solid var(--border);border-radius:24px;padding:48px 44px;max-width:480px;width:100%;text-align:center;box-shadow:var(--shadow2)}
.result-emoji{font-size:64px;margin-bottom:8px}
.result-score{font-family:'Playfair Display',serif;font-size:80px;font-weight:700;color:var(--indigo);line-height:1}
.result-label{font-size:20px;font-weight:700;color:var(--slate);margin-bottom:32px}
.result-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:32px}
.res-cell{background:var(--bg);border-radius:14px;padding:16px 10px;text-align:center}
.res-val{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;color:var(--slate)}
.res-lbl{font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.result-actions{display:flex;flex-direction:column;gap:10px}

/* LEADERBOARD */
#screen-leaderboard{background:var(--bg)}
.leaderboard-inner{max-width:680px;width:100%;padding:32px 0}
.leaderboard-list{display:flex;flex-direction:column;gap:8px}
.leaderboard-item{display:flex;align-items:center;gap:14px;background:var(--white);border:1px solid var(--border);border-radius:14px;padding:14px 20px}
.rank-badge{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;font-weight:700}
.rank-1,.rank-2,.rank-3{background:transparent}
.rank-other{background:var(--bg2);font-size:14px;color:var(--text-muted)}
.lb-info{flex:1}
.lb-name{font-weight:700;color:var(--slate);font-size:15px}
.lb-meta{font-size:12px;color:var(--text-muted);margin-top:2px}
.lb-score{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--indigo)}
.empty-state{text-align:center;padding:48px 24px;color:var(--text-muted)}
.empty-icon{font-size:48px;margin-bottom:14px}

/* ADMIN */
#screen-admin{background:var(--bg)}
.admin-layout{display:flex;flex:1;min-height:calc(100vh - 62px)}
.sidebar{width:250px;background:var(--white);border-right:1px solid var(--border);padding:24px 14px;display:flex;flex-direction:column;gap:2px;flex-shrink:0}
.sidebar-brand{padding:0 10px 20px;border-bottom:1px solid var(--border);margin-bottom:14px}
.sidebar-brand .sb-logo{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;color:var(--slate)}
.sidebar-brand .sb-logo span{color:var(--indigo)}
.sidebar-brand .sb-sub{font-size:11px;color:var(--coral);font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin-top:2px}
.sidebar-section{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--gray);padding:14px 12px 5px}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:9px;cursor:pointer;color:var(--text-muted);font-size:15px;font-weight:600;transition:all .15s}
.nav-item:hover{background:var(--bg);color:var(--text)}
.nav-item.active{background:rgba(59,79,204,0.08);color:var(--indigo)}
.nav-icon{font-size:15px;width:20px;text-align:center}
.admin-content{flex:1;padding:32px;overflow-y:auto;background:var(--bg)}
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:28px;gap:16px}
.page-title{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;color:var(--slate)}
.page-title small{display:block;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;font-weight:400;color:var(--text-muted);margin-top:3px}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:28px}
.stat-card{background:var(--white);border:1px solid var(--border);border-radius:16px;padding:22px;position:relative;overflow:hidden}
.stat-card:hover{box-shadow:var(--shadow)}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px}
.stat-card.red::before{background:#E05050}
.stat-card.gold::before{background:var(--coral)}
.stat-card.green::before{background:var(--green)}
.stat-card.blue::before{background:var(--indigo)}
.stat-card.purple::before{background:#6C3AB0}
.stat-icon{font-size:26px;margin-bottom:12px}
.stat-value{font-family:'Playfair Display',serif;font-size:38px;font-weight:700;line-height:1;margin-bottom:5px;color:var(--slate)}
.stat-label{font-size:13px;color:var(--text-muted);font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.table-card{background:var(--white);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:20px}
.table-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);background:var(--bg)}
.table-title{font-family:'Playfair Display',serif;font-size:18px;font-weight:600;color:var(--slate)}
table{width:100%;border-collapse:collapse}
thead tr{border-bottom:1px solid var(--border)}
th{text-align:left;padding:12px 22px;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--text-muted);background:var(--bg)}
td{padding:15px 22px;font-size:15px;border-bottom:1px solid rgba(28,43,58,0.05);color:var(--text)}
tr:last-child td{border-bottom:none}
tr:hover td{background:var(--bg)}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-green{background:rgba(30,158,107,0.10);color:var(--green);border:1px solid rgba(30,158,107,0.20)}
.badge-red{background:rgba(201,48,48,0.08);color:var(--red-wrong);border:1px solid rgba(201,48,48,0.18)}
.badge-gold{background:rgba(224,90,58,0.09);color:var(--coral);border:1px solid rgba(224,90,58,0.18)}
.badge-blue{background:rgba(59,79,204,0.08);color:var(--indigo);border:1px solid rgba(59,79,204,0.18)}
.badge-purple{background:rgba(108,58,176,0.08);color:#6C3AB0;border:1px solid rgba(108,58,176,0.18)}
.question-form{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:24px;margin-bottom:20px}
.option-row{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.option-row input[type=text]{flex:1;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;padding:10px 13px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;color:var(--text);outline:none}
.option-row input[type=text]:focus{border-color:var(--indigo);box-shadow:0 0 0 3px rgba(59,79,204,0.10)}
.option-row input[type=radio]{accent-color:var(--indigo);cursor:pointer;width:16px;height:16px}
.options-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.admin-create-card{background:rgba(108,58,176,0.05);border:1px solid rgba(108,58,176,0.18);border-radius:14px;padding:24px;margin-bottom:20px;position:relative;overflow:hidden}
.admin-create-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,#6C3AB0,#9B59B6)}
.admin-warning{background:rgba(224,90,58,0.07);border:1px solid rgba(224,90,58,0.18);border-radius:10px;padding:13px 16px;margin-bottom:18px;font-size:13px;color:var(--coral);line-height:1.5;display:flex;gap:10px;align-items:flex-start}
.admin-tab-content{display:none}
.admin-tab-content.active{display:block}
.filter-row{display:flex;align-items:center;gap:10px}
.filter-row select{background:var(--white);border:1.5px solid var(--border);border-radius:9px;padding:8px 12px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;color:var(--text);outline:none;cursor:pointer}
.user-actions{display:flex;gap:6px}

/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(28,43,58,0.55);z-index:1000;display:none;align-items:center;justify-content:center;padding:24px}
.modal-overlay.open{display:flex}
.modal-box{background:var(--white);border-radius:20px;padding:36px;max-width:420px;width:100%;box-shadow:var(--shadow2)}
.modal-box h3{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--slate);margin-bottom:12px}
.modal-box p{color:var(--text-muted);font-size:15px;line-height:1.6;margin-bottom:24px}
.modal-actions{display:flex;gap:10px;justify-content:flex-end}

/* GET STARTED CARD */
.get-started-card{background:var(--white);border:1px solid var(--border);border-radius:20px;padding:32px;margin-bottom:44px;box-shadow:var(--shadow)}
.gs-header{margin-bottom:24px}
.gs-title{font-family:'Playfair Display',serif;font-size:24px;font-weight:700;color:var(--slate);margin-bottom:8px}
.gs-sub{font-size:13px;color:var(--text-muted);line-height:1.6}
.gs-actions{display:flex;flex-direction:column;gap:10px}
.gs-btn-signin{width:100%;justify-content:center;background:var(--indigo);color:#fff;font-size:15px;padding:15px 26px;box-shadow:0 2px 12px rgba(59,79,204,0.28);border-radius:10px}
.gs-btn-signin:hover{background:var(--indigo-dark)}
.gs-btn-register{width:100%;justify-content:center;background:var(--white);color:var(--text);font-size:15px;padding:15px 26px;border:1.5px solid var(--border2);border-radius:10px}
.gs-btn-register:hover{border-color:var(--indigo);color:var(--indigo)}
.gs-divider{display:flex;align-items:center;gap:12px;color:var(--text-muted);font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin:2px 0 0}
.gs-divider::before,.gs-divider::after{content:'';flex:1;height:1px;background:var(--border)}
.gs-btn-admin{width:100%;justify-content:center;background:var(--bg);color:var(--text-muted);font-size:14px;padding:13px 26px;border:1px solid var(--border);border-radius:10px}
.gs-btn-admin:hover{border-color:var(--coral);color:var(--coral)}

/* TOAST */
.toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--slate);color:#fff;padding:12px 24px;border-radius:30px;font-size:14px;font-weight:600;z-index:9999;opacity:0;transition:all .3s;pointer-events:none;white-space:nowrap}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast.success{background:var(--green)}
.toast.error{background:var(--red-wrong)}

/* Loading spinner */
.spinner{width:40px;height:40px;border:4px solid var(--border);border-top-color:var(--indigo);border-radius:50%;animation:spin .8s linear infinite;margin:40px auto}
@keyframes spin{to{transform:rotate(360deg)}}

@media(max-width:700px){
  .auth-card{padding:32px 24px}
  .admin-layout{flex-direction:column}
  .sidebar{width:100%;flex-direction:row;flex-wrap:wrap;padding:12px}
  .sidebar-brand{display:none}
  .admin-content{padding:20px}
  .result-card{padding:32px 20px}
  .options-grid-2{grid-template-columns:1fr}
}
</style>
</head>
<body>

<!-- ===================== LANDING ===================== -->
<div id="screen-landing" class="screen active">
  <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
    <div class="landing-inner">
      <div class="brand-badge"><div class="brand-dot"></div> QuizForge — Nepal Knowledge Hub</div>
      <h1 class="landing-title">Nepal<br><span class="grad">Knowledge Vault</span></h1>
      <div class="get-started-card">
        <div class="gs-header">
          <div class="gs-title">Get Started</div>
          <p class="gs-sub">Sign in to track your scores, compete on the leaderboard, and unlock all categories.</p>
        </div>
        <div class="gs-actions">
          <button class="btn gs-btn-signin" onclick="showScreen('login')">🚀 Sign In &amp; Play</button>
          <button class="btn gs-btn-register" onclick="showScreen('register')">✨ Create Free Account</button>
          <div class="gs-divider"><span>ADMIN ACCESS</span></div>
          <button class="btn gs-btn-admin" onclick="showScreen('adminlogin')">⚙️ Admin Panel Login</button>
        </div>
      </div>
      <div class="landing-stats">
        <div class="lstat"><div class="lstat-num"><span id="lstatQ"><?= $qCount ?>+</span></div><div class="lstat-label">Questions</div></div>
        <div class="lstat"><div class="lstat-num"><span>5</span></div><div class="lstat-label">Categories</div></div>
        <div class="lstat"><div class="lstat-num"><span>3</span></div><div class="lstat-label">Difficulty Levels</div></div>
      </div>
    </div>
  </div>
</div>

<!-- ===================== LOGIN ===================== -->
<div id="screen-login" class="screen">
  <div style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
    <div class="auth-card">
      <div class="auth-icon">🏔️</div>
      <h2>Welcome Back</h2>
      <p>Sign in to continue your quiz journey and track your progress.</p>
      <div class="form-group"><label>Email Address</label><input type="email" id="loginEmail" placeholder="your@email.com"/></div>
      <div class="form-group"><label>Password</label><input type="password" id="loginPassword" placeholder="Your password" onkeydown="if(event.key==='Enter')doLogin()"/></div>
      <button class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;" onclick="doLogin()">Sign In →</button>
      <div class="auth-footer"><span>No account? </span><a onclick="showScreen('register')">Register free</a> &nbsp;·&nbsp; <a onclick="showScreen('landing')">← Home</a></div>
    </div>
  </div>
</div>

<!-- ===================== ADMIN LOGIN ===================== -->
<div id="screen-adminlogin" class="screen">
  <div style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
    <div class="auth-card" style="border-color:rgba(59,79,204,0.25);">
      <div class="auth-icon" style="background:rgba(59,79,204,0.08);border-color:rgba(59,79,204,0.20);">⚙️</div>
      <h2>Admin Access</h2>
      <p>Restricted area. Only authorized administrators can sign in here.</p>
      <div class="admin-warning"><span>🔒</span><span>Admin credentials are managed internally. Contact your system administrator if you need access.</span></div>
      <div class="form-group"><label>Admin Email</label><input type="email" id="adminLoginEmail" placeholder="admin@nepal.com"/></div>
      <div class="form-group"><label>Admin Password</label><input type="password" id="adminLoginPassword" placeholder="Admin password" onkeydown="if(event.key==='Enter')doAdminLogin()"/></div>
      <button class="btn btn-gold" style="width:100%;justify-content:center;margin-top:8px;" onclick="doAdminLogin()">⚙️ Access Admin Panel</button>
      <div class="auth-footer"><a onclick="showScreen('landing')">← Back to Home</a> &nbsp;·&nbsp; <a onclick="showScreen('login')">User Login</a></div>
    </div>
  </div>
</div>

<!-- ===================== REGISTER ===================== -->
<div id="screen-register" class="screen">
  <div style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
    <div class="auth-card">
      <div class="auth-icon">🎓</div>
      <h2>Create Account</h2>
      <p>Join thousands testing their Nepal knowledge. Free forever.</p>
      <div class="form-group"><label>Full Name</label><input type="text" id="regName" placeholder="Your full name"/></div>
      <div class="form-group"><label>Email Address</label><input type="email" id="regEmail" placeholder="your@email.com"/></div>
      <div class="form-group"><label>Password</label><input type="password" id="regPassword" placeholder="Min 6 characters" onkeydown="if(event.key==='Enter')doRegister()"/></div>
      <button class="btn btn-green" style="width:100%;justify-content:center;margin-top:8px;" onclick="doRegister()">Create Account →</button>
      <div class="auth-footer"><span>Already have an account? </span><a onclick="showScreen('login')">Sign in</a> &nbsp;·&nbsp; <a onclick="showScreen('landing')">← Home</a></div>
    </div>
  </div>
</div>

<!-- ===================== CATEGORIES ===================== -->
<div id="screen-categories" class="screen">
  <nav class="topnav">
    <div class="topnav-brand">Quiz<span>Forge</span></div>
    <div class="topnav-right">
      <div class="user-chip"><div class="user-avatar" id="userAvatarCat">U</div><span id="userNameCat">User</span></div>
      <button class="btn btn-ghost btn-sm" onclick="showScreen('leaderboard')">🏅 Leaderboard</button>
      <button class="btn btn-ghost btn-sm" onclick="doLogout()">Sign Out</button>
    </div>
  </nav>
  <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div class="categories-wrap">
      <h2 class="categories-title">Choose Your Quiz 🏆</h2>
      <p class="categories-sub">Select a category and difficulty level to begin your Nepal knowledge challenge</p>
      <div class="cat-grid" id="catGrid"></div>
      <div class="difficulty-row" id="diffRow">
        <button class="diff-btn active" onclick="setDiff('all',this)">⚡ All Levels</button>
        <button class="diff-btn" onclick="setDiff('easy',this)">🟢 Easy</button>
        <button class="diff-btn" onclick="setDiff('medium',this)">🟡 Medium</button>
        <button class="diff-btn" onclick="setDiff('hard',this)">🔴 Hard</button>
      </div>
      <button class="btn btn-primary" style="width:100%;max-width:320px;justify-content:center;font-size:17px;padding:16px;" onclick="startQuiz()">Start Quiz →</button>
    </div>
  </div>
</div>

<!-- ===================== QUIZ ===================== -->
<div id="screen-quiz" class="screen">
  <nav class="topnav">
    <div class="topnav-brand">Quiz<span>Forge</span></div>
    <div class="topnav-right">
      <div class="live-score" id="liveScore">0 pts</div>
      <button class="btn btn-ghost btn-sm" onclick="confirmQuit()">✕ Quit</button>
    </div>
  </nav>
  <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div class="quiz-wrap" style="max-width:640px;width:100%;">
      <div class="quiz-topbar">
        <div>
          <div style="font-size:12px;color:var(--text-muted);font-weight:600;" id="quizCategory">Category</div>
          <div style="font-size:13px;color:var(--text-muted);margin-top:2px;" id="quizQCounter">Question 1 of 10</div>
        </div>
        <div class="timer-ring">
          <svg width="60" height="60" viewBox="0 0 60 60">
            <defs><linearGradient id="tGrad" x1="0%" y1="0%" x2="100%" y2="0%"><stop offset="0%" stop-color="#3B4FCC"/><stop offset="100%" stop-color="#E05A3A"/></linearGradient></defs>
            <circle cx="30" cy="30" r="28" fill="none" stroke="var(--bg3)" stroke-width="4"/>
            <circle id="timerArc" cx="30" cy="30" r="28" fill="none" stroke="url(#tGrad)" stroke-width="4" stroke-linecap="round" stroke-dasharray="175.93" stroke-dashoffset="0"/>
          </svg>
          <div class="timer-text" id="timerText">30</div>
        </div>
      </div>
      <div class="quiz-progress-bar"><div class="quiz-progress-fill" id="quizProgressFill" style="width:0%"></div></div>
      <div class="q-chip" id="qChip">Q1 / 10 · Easy</div>
      <div class="q-text" id="qText">Loading question...</div>
      <div class="options-list" id="optionsList"></div>
      <div class="feedback-box" id="feedbackBox"></div>
      <button class="btn btn-primary" id="nextBtn" style="display:none;width:100%;justify-content:center;" onclick="nextQuestion()">Next Question →</button>
    </div>
  </div>
</div>

<!-- ===================== RESULT ===================== -->
<div id="screen-result" class="screen">
  <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div class="result-card">
      <div class="result-emoji" id="resultEmoji">🎉</div>
      <div class="result-score" id="resultScore">0%</div>
      <div class="result-label" id="resultLabel">Good Job!</div>
      <div class="result-grid">
        <div class="res-cell"><div class="res-val" id="resCorrect">0</div><div class="res-lbl">Correct</div></div>
        <div class="res-cell"><div class="res-val" id="resWrong">0</div><div class="res-lbl">Wrong</div></div>
        <div class="res-cell"><div class="res-val" id="resTime">0s</div><div class="res-lbl">Avg Time</div></div>
      </div>
      <div class="result-actions">
        <button class="btn btn-primary" style="justify-content:center;" onclick="showScreen('categories')">🔄 Play Again</button>
        <button class="btn btn-secondary" style="justify-content:center;" onclick="showScreen('leaderboard')">🏅 Leaderboard</button>
        <button class="btn btn-ghost" style="justify-content:center;" onclick="doLogout()">Sign Out</button>
      </div>
    </div>
  </div>
</div>

<!-- ===================== LEADERBOARD ===================== -->
<div id="screen-leaderboard" class="screen">
  <nav class="topnav">
    <div class="topnav-brand">Quiz<span>Forge</span></div>
    <div class="topnav-right">
      <button class="btn btn-ghost btn-sm" id="lbBackBtn" onclick="showScreen('categories')">← Back</button>
      <button class="btn btn-ghost btn-sm" onclick="doLogout()">Sign Out</button>
    </div>
  </nav>
  <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div class="leaderboard-inner">
      <h2 style="font-family:'Playfair Display',serif;font-size:32px;font-weight:700;color:var(--slate);margin-bottom:8px;">Leaderboard 🏆</h2>
      <p style="color:var(--text-muted);margin-bottom:28px;">Top players ranked by best score</p>
      <div class="leaderboard-list" id="leaderboardList"><div class="spinner"></div></div>
    </div>
  </div>
</div>

<!-- ===================== ADMIN ===================== -->
<div id="screen-admin" class="screen">
  <nav class="topnav">
    <div class="topnav-brand">Quiz<span>Forge</span> <span style="font-size:12px;color:var(--coral);font-weight:700;font-family:'Plus Jakarta Sans',sans-serif;margin-left:8px;">ADMIN</span></div>
    <div class="topnav-right">
      <span style="font-size:13px;color:var(--text-muted);" id="adminNameNav"></span>
      <button class="btn btn-ghost btn-sm" onclick="doLogout()">Sign Out</button>
    </div>
  </nav>
  <div class="admin-layout">
    <nav class="sidebar">
      <div class="sidebar-brand">
        <div class="sb-logo">Quiz<span>Forge</span></div>
        <div class="sb-sub">Admin Panel</div>
      </div>
      <div class="sidebar-section">Main</div>
      <div class="nav-item active" onclick="adminTab('overview',this)"><span class="nav-icon">📊</span> Overview</div>
      <div class="sidebar-section">Manage</div>
      <div class="nav-item" onclick="adminTab('questions',this)"><span class="nav-icon">❓</span> Questions</div>
      <div class="nav-item" onclick="adminTab('users',this)"><span class="nav-icon">👥</span> Users</div>
      <div class="nav-item" onclick="adminTab('results',this)"><span class="nav-icon">📈</span> Results</div>
      <div class="sidebar-section">System</div>
      <div class="nav-item" onclick="adminTab('createadmin',this)"><span class="nav-icon">🔐</span> Admin Accounts</div>
    </nav>
    <main class="admin-content">
      <p id="adminWelcome" style="font-size:14px;color:var(--text-muted);margin-bottom:24px;font-weight:600;"></p>

      <!-- OVERVIEW -->
      <div id="tab-overview" class="admin-tab-content active">
        <div class="page-header"><div class="page-title">Overview <small>Platform statistics at a glance</small></div></div>
        <div class="stats-grid" id="statsGrid"><div class="spinner"></div></div>
      </div>

      <!-- QUESTIONS -->
      <div id="tab-questions" class="admin-tab-content">
        <div class="page-header">
          <div class="page-title">Question Bank <small id="qBankCount">Loading...</small></div>
          <div class="filter-row">
            <select id="filterCat" onchange="renderQTable()">
              <option value="all">All Categories</option>
              <option value="nepal-history">🏰 Nepal History</option>
              <option value="nepal-geo">🗺️ Nepal Geography</option>
              <option value="nepal-culture">🎭 Nepal Culture</option>
              <option value="nepal-politics">🏛️ Nepal Politics</option>
              <option value="general-knowledge">🌍 General Knowledge</option>
            </select>
          </div>
        </div>
        <div class="question-form">
          <h3 style="font-family:'Playfair Display',serif;font-size:18px;font-weight:600;margin-bottom:20px;color:var(--slate);">Add New Question</h3>
          <div class="form-group"><label>Question Text</label><textarea id="aqText" rows="3" placeholder="Enter the question..."></textarea></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
            <div class="form-group" style="margin:0"><label>Category</label>
              <select id="aqCategory">
                <option value="nepal-history">🏰 Nepal History</option>
                <option value="nepal-geo">🗺️ Nepal Geography</option>
                <option value="nepal-culture">🎭 Nepal Culture</option>
                <option value="nepal-politics">🏛️ Nepal Politics</option>
                <option value="general-knowledge">🌍 General Knowledge</option>
              </select>
            </div>
            <div class="form-group" style="margin:0"><label>Difficulty</label>
              <select id="aqDiff"><option value="easy">🟢 Easy</option><option value="medium">🟡 Medium</option><option value="hard">🔴 Hard</option></select>
            </div>
          </div>
          <div style="margin-bottom:6px;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--text-muted);">Options — select the correct answer</div>
          <div class="options-grid-2">
            <div class="option-row"><input type="radio" name="aqCorrect" value="0"><span class="option-label" style="font-size:11px;min-width:24px;height:24px;">A</span><input type="text" id="aqOpt0" placeholder="Option A"/></div>
            <div class="option-row"><input type="radio" name="aqCorrect" value="1"><span class="option-label" style="font-size:11px;min-width:24px;height:24px;">B</span><input type="text" id="aqOpt1" placeholder="Option B"/></div>
            <div class="option-row"><input type="radio" name="aqCorrect" value="2"><span class="option-label" style="font-size:11px;min-width:24px;height:24px;">C</span><input type="text" id="aqOpt2" placeholder="Option C"/></div>
            <div class="option-row"><input type="radio" name="aqCorrect" value="3"><span class="option-label" style="font-size:11px;min-width:24px;height:24px;">D</span><input type="text" id="aqOpt3" placeholder="Option D"/></div>
          </div>
          <div style="display:flex;gap:10px;margin-top:16px;">
            <button class="btn btn-primary btn-sm" onclick="addQuestion()">Save Question</button>
            <button class="btn btn-ghost btn-sm" onclick="clearAQForm()">Clear</button>
          </div>
        </div>
        <div class="table-card">
          <div class="table-head"><div class="table-title">All Questions</div></div>
          <table><thead><tr><th>#</th><th>Question</th><th>Category</th><th>Difficulty</th><th>Action</th></tr></thead>
          <tbody id="qTableBody"><tr><td colspan="5" style="text-align:center;padding:30px;"><div class="spinner"></div></td></tr></tbody></table>
        </div>
      </div>

      <!-- USERS -->
      <div id="tab-users" class="admin-tab-content">
        <div class="page-header"><div class="page-title">Users <small id="userCount">Loading...</small></div></div>
        <div class="table-card">
          <div class="table-head"><div class="table-title">Registered Users</div></div>
          <table><thead><tr><th>Name</th><th>Email</th><th>Quizzes</th><th>Best Score</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody id="usersTableBody"><tr><td colspan="6" style="text-align:center;padding:30px;"><div class="spinner"></div></td></tr></tbody></table>
        </div>
      </div>

      <!-- RESULTS -->
      <div id="tab-results" class="admin-tab-content">
        <div class="page-header"><div class="page-title">Quiz Results <small>All attempts</small></div></div>
        <div class="stats-grid" id="resultsStats" style="grid-template-columns:repeat(3,1fr)"></div>
        <div class="table-card">
          <div class="table-head"><div class="table-title">Recent Attempts</div></div>
          <table><thead><tr><th>Player</th><th>Category</th><th>Score</th><th>Correct</th><th>Wrong</th><th>Date</th></tr></thead>
          <tbody id="resultsTableBody"><tr><td colspan="6" style="text-align:center;padding:30px;"><div class="spinner"></div></td></tr></tbody></table>
        </div>
      </div>

      <!-- CREATE ADMIN -->
      <div id="tab-createadmin" class="admin-tab-content">
        <div class="page-header"><div class="page-title">Admin Accounts <small>Manage administrator access</small></div></div>
        <div class="admin-create-card">
          <h3 style="font-family:'Playfair Display',serif;font-size:18px;font-weight:600;margin-bottom:6px;color:var(--slate);">🔐 Create New Admin Account</h3>
          <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px;">Admin accounts have full access to the management panel.</p>
          <div class="admin-warning"><span>⚠️</span><span>Create admin accounts only for trusted individuals. Admin access allows full control over users, questions, and results.</span></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-group"><label>Full Name</label><input type="text" id="cadName" placeholder="Admin name"/></div>
            <div class="form-group"><label>Email Address</label><input type="email" id="cadEmail" placeholder="admin@example.com"/></div>
            <div class="form-group"><label>Password</label><input type="password" id="cadPass" placeholder="Min 6 chars"/></div>
            <div class="form-group"><label>Confirm Password</label><input type="password" id="cadPass2" placeholder="Repeat password"/></div>
          </div>
          <button class="btn btn-purple btn-sm" onclick="createAdmin()">Create Admin Account</button>
        </div>
        <div class="table-card">
          <div class="table-head"><div class="table-title">Current Admins</div></div>
          <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead>
          <tbody id="adminListBody"></tbody></table>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- ===================== MODALS ===================== -->
<div id="quitModal" class="modal-overlay">
  <div class="modal-box">
    <h3>Quit Quiz?</h3>
    <p>Your current progress will be lost. Are you sure you want to quit?</p>
    <div class="modal-actions">
      <button class="btn btn-ghost btn-sm" onclick="closeQuitModal()">Continue Playing</button>
      <button class="btn btn-danger btn-sm" onclick="doQuit()">Yes, Quit</button>
    </div>
  </div>
</div>

<div id="deleteUserModal" class="modal-overlay">
  <div class="modal-box">
    <h3>Delete User?</h3>
    <p id="deleteUserMsg">Are you sure?</p>
    <div class="modal-actions">
      <button class="btn btn-ghost btn-sm" onclick="closeDeleteUserModal()">Cancel</button>
      <button class="btn btn-danger btn-sm" onclick="confirmDeleteUser()">Delete</button>
    </div>
  </div>
</div>

<div id="toast" class="toast"></div>

<!-- ===================== JAVASCRIPT ===================== -->
<script>
const API = (action, data = null, method = 'GET') => {
  const url = `api/index.php?action=${action}`;
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  if (data) { opts.method = 'POST'; opts.body = JSON.stringify(data); }
  return fetch(url, opts).then(r => r.json());
};

const CATEGORIES = [
  { id:'nepal-history',      name:'Nepal History',      icon:'🏰' },
  { id:'nepal-geo',          name:'Nepal Geography',    icon:'🗺️' },
  { id:'nepal-culture',      name:'Nepal Culture',      icon:'🎭' },
  { id:'nepal-politics',     name:'Nepal Politics',     icon:'🏛️' },
  { id:'general-knowledge',  name:'General Knowledge',  icon:'🌍' },
];

let state = {
  currentUser:   null,
  selectedCat:   null,
  selectedDiff:  'all',
  quiz:          { questions:[], current:0, score:0, correct:0, wrong:0, answered:false, timer:null, timeLeft:30, startTime:0, currentShuffledCorrect:0, currentCorrectText:'' },
  deleteTargetId: null,
  allQuestions:  [],
};

// ── Navigation ──────────────────────────────────────────────
function showScreen(name) {
  document.querySelectorAll('.screen').forEach(s => s.classList.remove('active'));
  const el = document.getElementById('screen-' + name);
  if (el) el.classList.add('active');
  if (name === 'categories') renderCategories();
  if (name === 'leaderboard') renderLeaderboard();
  if (name === 'admin') renderAdmin();
}

// ── Auth ────────────────────────────────────────────────────
async function doLogin() {
  const email = document.getElementById('loginEmail').value.trim();
  const pass  = document.getElementById('loginPassword').value.trim();
  if (!email || !pass) return showToast('Please fill all fields', 'error');
  const res = await API('login', { email, password: pass });
  if (!res.ok) return showToast(res.msg, 'error');
  state.currentUser = res.user;
  showToast('Welcome back, ' + res.user.name.split(' ')[0] + '! 🎉', 'success');
  showScreen('categories');
}

async function doAdminLogin() {
  const email = document.getElementById('adminLoginEmail').value.trim();
  const pass  = document.getElementById('adminLoginPassword').value.trim();
  if (!email || !pass) return showToast('Please fill all fields', 'error');
  const res = await API('admin_login', { email, password: pass });
  if (!res.ok) return showToast(res.msg, 'error');
  state.currentUser = res.user;
  document.getElementById('adminNameNav').textContent = res.user.name;
  document.getElementById('adminWelcome').textContent = 'Welcome back, ' + res.user.name + ' 👋';
  showToast('Welcome, ' + res.user.name + '! ⚙️', 'success');
  showScreen('admin');
  adminTab('overview', document.querySelector('.nav-item.active'));
}

async function doRegister() {
  const name  = document.getElementById('regName').value.trim();
  const email = document.getElementById('regEmail').value.trim();
  const pass  = document.getElementById('regPassword').value.trim();
  const res = await API('register', { name, email, password: pass });
  if (!res.ok) return showToast(res.msg, 'error');
  showToast(res.msg, 'success');
  ['regName','regEmail','regPassword'].forEach(id => document.getElementById(id).value = '');
  showScreen('login');
}

async function doLogout() {
  await API('logout', {});
  state.currentUser = null;
  if (state.quiz.timer) clearInterval(state.quiz.timer);
  showScreen('landing');
}

// ── Categories ───────────────────────────────────────────────
async function renderCategories() {
  const grid = document.getElementById('catGrid');
  if (!grid) return;
  grid.innerHTML = '<div class="spinner"></div>';

  // Fetch question counts per category
  const res = await API('questions&category=all');
  const all  = await fetchAllQuestions();
  state.allQuestions = all;

  grid.innerHTML = '';
  CATEGORIES.forEach(cat => {
    const count = all.filter(q => q.category === cat.id).length;
    const div = document.createElement('div');
    div.className = 'cat-card' + (state.selectedCat === cat.id ? ' selected' : '');
    div.innerHTML = `<div class="cat-icon">${cat.icon}</div><div class="cat-name">${cat.name}</div><div class="cat-count">${count} questions available</div>`;
    div.onclick = () => {
      state.selectedCat = cat.id;
      document.querySelectorAll('.cat-card').forEach(c => c.classList.remove('selected'));
      div.classList.add('selected');
    };
    grid.appendChild(div);
  });

  if (state.currentUser) {
    document.getElementById('userNameCat').textContent = state.currentUser.name.split(' ')[0];
    document.getElementById('userAvatarCat').textContent = state.currentUser.name[0].toUpperCase();
  }
}

async function fetchAllQuestions() {
  // Fetch all categories
  const promises = CATEGORIES.map(c =>
    fetch(`api/index.php?action=questions&category=${c.id}&difficulty=all`)
      .then(r => r.json())
      .then(d => d.questions || [])
  );
  const results = await Promise.all(promises);
  return results.flat();
}

function setDiff(d, btn) {
  state.selectedDiff = d;
  document.querySelectorAll('.diff-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}

// ── Quiz Engine ───────────────────────────────────────────────
async function startQuiz() {
  if (!state.selectedCat) return showToast('Please select a category first!', 'error');
  showToast('Loading questions…');

  const params = `category=${state.selectedCat}` + (state.selectedDiff !== 'all' ? `&difficulty=${state.selectedDiff}` : '');
  // Fetch more so we can shuffle and pick 10
  const res = await fetch(`api/index.php?action=questions&${params}`).then(r => r.json());
  let pool = res.questions || [];
  if (pool.length === 0) return showToast('No questions available for this filter!', 'error');

  pool = pool.sort(() => Math.random() - 0.5).slice(0, Math.min(10, pool.length));
  state.quiz = { questions: pool, current: 0, score: 0, correct: 0, wrong: 0, answered: false, timer: null, timeLeft: 30, startTime: Date.now(), currentShuffledCorrect: 0, currentCorrectText: '' };
  showScreen('quiz');
  renderQuestion();
}

function renderQuestion() {
  const qz = state.quiz;
  const question = qz.questions[qz.current];
  const total = qz.questions.length;
  const cat = CATEGORIES.find(c => c.id === question.category);
  document.getElementById('quizCategory').textContent = (cat ? cat.icon + ' ' + cat.name : '') + ' · ' + question.difficulty.toUpperCase();
  document.getElementById('quizQCounter').textContent = `Question ${qz.current + 1} of ${total}`;
  document.getElementById('qChip').textContent = `Q${qz.current + 1} / ${total} · ${question.difficulty.charAt(0).toUpperCase() + question.difficulty.slice(1)}`;
  document.getElementById('qText').textContent = question.text;
  document.getElementById('quizProgressFill').style.width = (qz.current / total * 100) + '%';
  document.getElementById('liveScore').textContent = qz.score + ' pts';

  const correctText = question.options[question.correct];
  const shuffled = question.options.map((text, i) => ({ text, originalIndex: i })).sort(() => Math.random() - 0.5);
  const shuffledCorrectIndex = shuffled.findIndex(o => o.text === correctText);
  state.quiz.currentShuffledCorrect = shuffledCorrectIndex;
  state.quiz.currentCorrectText = correctText;

  const list = document.getElementById('optionsList');
  list.innerHTML = '';
  ['A','B','C','D'].forEach((label, i) => {
    const btn = document.createElement('button');
    btn.className = 'option-btn';
    btn.innerHTML = `<span class="option-label">${label}</span>${shuffled[i].text}`;
    btn.onclick = () => answerQuestion(i, shuffledCorrectIndex, shuffled[i].text, shuffled);
    list.appendChild(btn);
  });

  const fb = document.getElementById('feedbackBox');
  fb.style.display = 'none'; fb.className = 'feedback-box';
  document.getElementById('nextBtn').style.display = 'none';
  qz.answered = false;
  startTimer();
}

function startTimer() {
  if (state.quiz.timer) clearInterval(state.quiz.timer);
  state.quiz.timeLeft = 30;
  const arc = document.getElementById('timerArc');
  const txt = document.getElementById('timerText');
  const circ = 175.93;
  updateTimerUI(30, arc, txt, circ);
  state.quiz.timer = setInterval(() => {
    state.quiz.timeLeft--;
    updateTimerUI(state.quiz.timeLeft, arc, txt, circ);
    if (state.quiz.timeLeft <= 0) { clearInterval(state.quiz.timer); if (!state.quiz.answered) timeOut(); }
  }, 1000);
}

function updateTimerUI(t, arc, txt, circ) {
  arc.style.strokeDashoffset = circ - (t / 30) * circ;
  txt.textContent = t;
  txt.className = 'timer-text' + (t <= 10 ? ' timer-danger' : '');
  txt.style.animation = t <= 5 ? 'timerPulse 0.5s infinite' : '';
  arc.style.stroke = t <= 10 ? '#C93030' : 'url(#tGrad)';
}

function timeOut() {
  if (state.quiz.answered) return;
  state.quiz.answered = true;
  state.quiz.wrong++;
  const correctIdx = state.quiz.currentShuffledCorrect;
  document.querySelectorAll('.option-btn').forEach((btn, i) => {
    btn.disabled = true;
    if (i === correctIdx) btn.classList.add('correct');
  });
  const fb = document.getElementById('feedbackBox');
  fb.className = 'feedback-box wrong'; fb.style.display = 'block';
  fb.innerHTML = `⏰ <strong>Time's Up!</strong> The correct answer was: <strong>${state.quiz.currentCorrectText}</strong>.`;
  document.getElementById('nextBtn').style.display = 'flex';
}

function answerQuestion(idx, shuffledCorrectIndex, selectedText, shuffled) {
  if (state.quiz.answered) return;
  state.quiz.answered = true;
  clearInterval(state.quiz.timer);
  const question = state.quiz.questions[state.quiz.current];
  const btns = document.querySelectorAll('.option-btn');
  const fb = document.getElementById('feedbackBox');
  btns[idx].classList.add('selected');
  btns.forEach((btn, i) => { btn.disabled = true; if (i === shuffledCorrectIndex) btn.classList.add('correct'); });
  const correctText = shuffled[shuffledCorrectIndex].text;
  if (idx === shuffledCorrectIndex) {
    const pts = question.difficulty === 'hard' ? 30 : question.difficulty === 'medium' ? 20 : 10;
    state.quiz.score += pts + Math.floor(state.quiz.timeLeft * 0.5);
    state.quiz.correct++;
    fb.className = 'feedback-box correct';
    fb.innerHTML = `✅ <strong>Correct! +${pts} points</strong> Well done!`;
  } else {
    btns[idx].classList.add('wrong');
    state.quiz.wrong++;
    fb.className = 'feedback-box wrong';
    fb.innerHTML = `❌ <strong>Wrong!</strong> The correct answer was <strong>${correctText}</strong>.`;
  }
  fb.style.display = 'block';
  document.getElementById('liveScore').textContent = state.quiz.score + ' pts';
  document.getElementById('nextBtn').style.display = 'flex';
}

function nextQuestion() {
  state.quiz.current++;
  if (state.quiz.current >= state.quiz.questions.length) endQuiz();
  else renderQuestion();
}

async function endQuiz() {
  clearInterval(state.quiz.timer);
  const total = state.quiz.questions.length;
  const pct   = Math.round((state.quiz.correct / total) * 100);
  const avgTime = Math.round((Date.now() - state.quiz.startTime) / total / 1000);
  document.getElementById('resultScore').textContent = pct + '%';
  document.getElementById('resCorrect').textContent = state.quiz.correct;
  document.getElementById('resWrong').textContent   = state.quiz.wrong;
  document.getElementById('resTime').textContent    = avgTime + 's';
  let emoji = '😟', label = 'Keep Practicing!';
  if (pct >= 90) { emoji = '🏆'; label = 'Outstanding! Nepal Expert!'; }
  else if (pct >= 75) { emoji = '🎉'; label = 'Excellent Work!'; }
  else if (pct >= 60) { emoji = '👍'; label = 'Good Job!'; }
  else if (pct >= 40) { emoji = '📚'; label = 'Keep Studying!'; }
  document.getElementById('resultEmoji').textContent = emoji;
  document.getElementById('resultLabel').textContent = label;

  if (state.currentUser) {
    const catName = CATEGORIES.find(c => c.id === state.selectedCat)?.name || state.selectedCat;
    await API('save_result', { category: catName, score: pct, correct: state.quiz.correct, wrong: state.quiz.wrong });
    const me = await API('me');
    if (me.ok) state.currentUser = me.user;
  }
  showScreen('result');
}

function confirmQuit() { document.getElementById('quitModal').classList.add('open'); }
function closeQuitModal() { document.getElementById('quitModal').classList.remove('open'); }
function doQuit() { clearInterval(state.quiz.timer); closeQuitModal(); showScreen('categories'); }

// ── Leaderboard ───────────────────────────────────────────────
async function renderLeaderboard() {
  const list = document.getElementById('leaderboardList');
  if (!list) return;
  list.innerHTML = '<div class="spinner"></div>';
  const res = await API('leaderboard');
  const players = res.players || [];
  list.innerHTML = '';
  if (players.length === 0) {
    list.innerHTML = '<div class="empty-state"><div class="empty-icon">🏅</div><p>No players on the leaderboard yet. Be the first!</p></div>';
    return;
  }
  players.forEach((u, i) => {
    const rank = i + 1;
    const div = document.createElement('div');
    div.className = 'leaderboard-item';
    div.innerHTML = `
      <div class="rank-badge rank-${rank <= 3 ? rank : 'other'}">${rank <= 3 ? ['🥇','🥈','🥉'][rank-1] : rank}</div>
      <div class="user-avatar" style="width:40px;height:40px;font-size:16px;">${u.name[0]}</div>
      <div class="lb-info">
        <div class="lb-name">${u.name}</div>
        <div class="lb-meta">${u.quizzes} quiz${u.quizzes !== 1 ? 'zes' : ''} played · Joined ${u.joined}</div>
      </div>
      <div class="lb-score">${u.best_score}%</div>`;
    list.appendChild(div);
  });
}

// ── Admin ─────────────────────────────────────────────────────
async function renderAdmin() {
  const res = await API('admin_stats');
  const s   = res.stats || {};
  const sg  = document.getElementById('statsGrid');
  if (sg) sg.innerHTML = `
    <div class="stat-card red"><div class="stat-icon">❓</div><div class="stat-value">${s.questions||0}</div><div class="stat-label">Total Questions</div></div>
    <div class="stat-card blue"><div class="stat-icon">👥</div><div class="stat-value">${s.users||0}</div><div class="stat-label">Registered Users</div></div>
    <div class="stat-card gold"><div class="stat-icon">📊</div><div class="stat-value">${s.results||0}</div><div class="stat-label">Quiz Attempts</div></div>
    <div class="stat-card green"><div class="stat-icon">🏔️</div><div class="stat-value">5</div><div class="stat-label">Categories</div></div>
    <div class="stat-card purple"><div class="stat-icon">🔐</div><div class="stat-value">${s.admins||0}</div><div class="stat-label">Admin Accounts</div></div>
  `;
  renderQTable();
}

function adminTab(name, el) {
  document.querySelectorAll('.admin-tab-content').forEach(t => t.classList.remove('active'));
  const tab = document.getElementById('tab-' + name);
  if (tab) tab.classList.add('active');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  if (el) el.classList.add('active');
  if (name === 'questions')   renderQTable();
  if (name === 'users')       renderUsersTable();
  if (name === 'results')     renderResultsTable();
  if (name === 'createadmin') renderAdminList();
  if (name === 'overview')    renderAdmin();
}

async function renderQTable() {
  const tbody  = document.getElementById('qTableBody');
  const filter = document.getElementById('filterCat')?.value || 'all';
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;"><div class="spinner"></div></td></tr>';

  const catParam  = filter === 'all' ? '' : `&category=${filter}`;
  const res = await fetch(`api/index.php?action=questions${catParam}`).then(r => r.json());
  const qs  = res.questions || [];
  const count = document.getElementById('qBankCount');
  if (count) count.textContent = qs.length + ' questions (showing up to 10 per fetch)';

  tbody.innerHTML = '';
  if (qs.length === 0) { tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:30px;">No questions found</td></tr>'; return; }
  qs.forEach((q, i) => {
    const cat = CATEGORIES.find(c => c.id === q.category);
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td style="color:var(--text-muted);font-size:13px;">${i+1}</td>
      <td style="max-width:300px;font-size:13px;">${String(q.text).substring(0,85)}${q.text.length>85?'…':''}</td>
      <td>${cat ? cat.icon + ' ' + cat.name : q.category}</td>
      <td><span class="badge ${q.difficulty==='easy'?'badge-green':q.difficulty==='medium'?'badge-gold':'badge-red'}">${q.difficulty}</span></td>
      <td><button class="btn btn-danger btn-xs" onclick="deleteQuestion(${q.id})">🗑 Delete</button></td>`;
    tbody.appendChild(tr);
  });
}

async function deleteQuestion(id) {
  const res = await API('delete_question', { id });
  if (!res.ok) return showToast(res.msg, 'error');
  showToast('Question deleted', 'error');
  renderQTable();
  renderAdmin();
}

async function renderUsersTable() {
  const tbody = document.getElementById('usersTableBody');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;"><div class="spinner"></div></td></tr>';
  const res   = await API('admin_users');
  const users = (res.users || []).filter(u => u.role !== 'admin');
  const count = document.getElementById('userCount');
  if (count) count.textContent = users.length + ' registered users';
  tbody.innerHTML = '';
  if (users.length === 0) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">No users registered yet</td></tr>'; return; }
  users.forEach(u => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><div style="display:flex;align-items:center;gap:10px;"><div class="user-avatar">${u.name[0]}</div><div style="font-weight:600;">${u.name}</div></div></td>
      <td style="color:var(--text-muted);font-size:13px;">${u.email}</td>
      <td style="font-weight:600;">${u.quizzes}</td>
      <td><span class="badge ${u.best_score>=75?'badge-green':u.best_score>=50?'badge-gold':'badge-red'}">${u.best_score}%</span></td>
      <td style="color:var(--text-muted);font-size:12px;">${u.joined}</td>
      <td><button class="btn btn-danger btn-xs" onclick="promptDeleteUser(${u.id}, '${u.name.replace(/'/g,"\\'")}')">🗑</button></td>`;
    tbody.appendChild(tr);
  });
}

function promptDeleteUser(id, name) {
  state.deleteTargetId = id;
  document.getElementById('deleteUserMsg').textContent = `Are you sure you want to permanently delete "${name}"? All their quiz history will also be removed.`;
  document.getElementById('deleteUserModal').classList.add('open');
}

async function confirmDeleteUser() {
  if (!state.deleteTargetId) return;
  const res = await API('delete_user', { id: state.deleteTargetId });
  if (!res.ok) return showToast(res.msg, 'error');
  state.deleteTargetId = null;
  closeDeleteUserModal();
  renderAdmin();
  renderUsersTable();
  showToast('User deleted', 'error');
}

function closeDeleteUserModal() {
  document.getElementById('deleteUserModal').classList.remove('open');
  state.deleteTargetId = null;
}

async function renderResultsTable() {
  const tbody  = document.getElementById('resultsTableBody');
  const rStats = document.getElementById('resultsStats');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;"><div class="spinner"></div></td></tr>';
  const res     = await API('admin_results');
  const results = res.results || [];
  const statRes = await API('admin_stats');
  const s = statRes.stats || {};
  if (rStats) rStats.innerHTML = `
    <div class="stat-card gold"><div class="stat-icon">📊</div><div class="stat-value">${s.results||0}</div><div class="stat-label">Total Attempts</div></div>
    <div class="stat-card green"><div class="stat-icon">📈</div><div class="stat-value">${s.avg_score||0}%</div><div class="stat-label">Average Score</div></div>
    <div class="stat-card blue"><div class="stat-icon">🏆</div><div class="stat-value">${s.best_score||0}%</div><div class="stat-label">Highest Score</div></div>
  `;
  tbody.innerHTML = '';
  if (results.length === 0) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">No results yet</td></tr>'; return; }
  results.forEach(r => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><div style="display:flex;align-items:center;gap:8px;"><div class="user-avatar" style="width:24px;height:24px;font-size:11px;">${r.user_name[0]}</div>${r.user_name}</div></td>
      <td style="color:var(--text-muted);">${r.category}</td>
      <td><span class="badge ${r.score>=75?'badge-green':r.score>=50?'badge-gold':'badge-red'}">${r.score}%</span></td>
      <td style="color:var(--green);font-weight:600;">${r.correct}</td>
      <td style="color:var(--red-wrong);font-weight:600;">${r.wrong}</td>
      <td style="color:var(--text-muted);font-size:12px;">${r.played_at.split(' ')[0]}</td>`;
    tbody.appendChild(tr);
  });
}

async function renderAdminList() {
  const tbody = document.getElementById('adminListBody');
  if (!tbody) return;
  const res    = await API('admin_users');
  const admins = (res.users || []).filter(u => u.role === 'admin');
  tbody.innerHTML = '';
  admins.forEach(a => {
    const isSelf = state.currentUser && state.currentUser.id === parseInt(a.id);
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><div style="display:flex;align-items:center;gap:10px;"><div class="user-avatar" style="background:linear-gradient(135deg,#3B4FCC,#E05A3A);">${a.name[0]}</div>
        <div><div style="font-weight:600;">${a.name}</div><div style="font-size:11px;color:var(--text-muted);">${isSelf?'Current Session':'Admin'}</div></div></div></td>
      <td style="color:var(--text-muted);">${a.email}</td>
      <td><span class="badge badge-gold">⚙️ Admin</span></td>
      <td>${isSelf ? '<span style="font-size:12px;color:var(--text-muted);">Cannot delete self</span>' : `<button class="btn btn-danger btn-xs" onclick="deleteAdminAccount(${a.id})">Remove</button>`}</td>`;
    tbody.appendChild(tr);
  });
}

async function createAdmin() {
  const name  = document.getElementById('cadName').value.trim();
  const email = document.getElementById('cadEmail').value.trim();
  const pass  = document.getElementById('cadPass').value.trim();
  const pass2 = document.getElementById('cadPass2').value.trim();
  const res   = await API('create_admin', { name, email, password: pass, password2: pass2 });
  if (!res.ok) return showToast(res.msg, 'error');
  ['cadName','cadEmail','cadPass','cadPass2'].forEach(id => { const el = document.getElementById(id); if(el) el.value=''; });
  renderAdminList();
  showToast(res.msg, 'success');
}

async function deleteAdminAccount(id) {
  const res = await API('delete_admin', { id });
  if (!res.ok) return showToast(res.msg, 'error');
  renderAdminList();
  showToast('Admin account removed', 'error');
}

async function addQuestion() {
  const text = document.getElementById('aqText').value.trim();
  const cat  = document.getElementById('aqCategory').value;
  const diff = document.getElementById('aqDiff').value;
  const opts = [0,1,2,3].map(i => document.getElementById('aqOpt'+i).value.trim());
  const correctR = document.querySelector('input[name="aqCorrect"]:checked');
  if (!text)                         return showToast('Please enter a question text', 'error');
  if (opts.some(o => !o))            return showToast('Please fill all 4 options', 'error');
  if (!correctR)                     return showToast('Please select the correct answer', 'error');
  const res = await API('add_question', { text, category: cat, difficulty: diff, options: opts, correct: parseInt(correctR.value) });
  if (!res.ok) return showToast(res.msg, 'error');
  clearAQForm();
  showToast('Question saved ✅', 'success');
  renderQTable();
}

function clearAQForm() {
  document.getElementById('aqText').value = '';
  [0,1,2,3].forEach(i => document.getElementById('aqOpt'+i).value = '');
  document.querySelectorAll('input[name="aqCorrect"]').forEach(r => r.checked = false);
}

// ── Toast ─────────────────────────────────────────────────────
function showToast(msg, type = '') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast ' + type + ' show';
  setTimeout(() => t.classList.remove('show'), 3200);
}

// ── Init ──────────────────────────────────────────────────────
window.onload = async () => {
  // Check for existing session
  const res = await API('me');
  if (res.ok) {
    state.currentUser = res.user;
    if (res.user.role === 'admin') {
      document.getElementById('adminNameNav').textContent = res.user.name;
      document.getElementById('adminWelcome').textContent = 'Welcome back, ' + res.user.name + ' 👋';
      showScreen('admin');
    } else {
      showScreen('categories');
    }
  }
};
</script>
</body>
</html>
