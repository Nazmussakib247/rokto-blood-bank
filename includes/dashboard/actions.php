<?php
/**
 * Dashboard POST actions. Included by dashboard.php after require_login();
 * expects $user, $uid and $today to be set. Every branch ends in a redirect.
 */

function recompute_last_donation(int $uid): void
{
    $r = row('SELECT MAX(donation_date) AS m FROM donations WHERE user_id = ?', [$uid]);
    q('UPDATE users SET last_donation_date = ? WHERE id = ?', [$r['m'] ?? null, $uid]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??'');
        $gender=trim($_POST['gender']??''); $dob=trim($_POST['date_of_birth']??''); $bg=trim($_POST['blood_group']??'');
        $district=trim($_POST['district']??''); $upazila=trim($_POST['upazila']??'');
        $unionName=trim($_POST['union_name']??''); $wardNo=trim($_POST['ward_no']??'');
        $address=trim($_POST['address']??'');
        $errs=[];
        if ($name==='') $errs[]=t('err_name');
        if (!validate_email($email)) $errs[]=t('err_email_invalid');
        if (!validate_bd_phone($phone)) $errs[]=t('err_phone_invalid');
        if (!in_array($gender,['male','female','other'],true)) $errs[]=t('err_gender');
        if (!validate_blood_group($bg)) $errs[]=t('err_blood_group');
        if ($district==='' || !row('SELECT id FROM districts WHERE name=?',[$district])) $errs[]=t('err_district');
        // Changing the email moves account recovery to a new inbox, so ask for the password.
        if ($email !== $user['email'] && !password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) {
            $errs[]=t('err_email_change_password');
        }
        $dobObj=DateTime::createFromFormat('Y-m-d',$dob);
        if (!$dobObj || $dobObj->format('Y-m-d')!==$dob) { $errs[]=t('err_dob'); }
        else { $age=(int)$dobObj->diff(new DateTime($today))->y; if ($age<18||$age>60) $errs[]=t('err_dob_range'); }
        if (!$errs && row('SELECT id FROM users WHERE email=? AND id<>?',[$email,$uid])) $errs[]=t('err_email_taken');
        if (!$errs && row('SELECT id FROM users WHERE phone=? AND id<>?',[$phone,$uid])) $errs[]=t('err_phone_taken');
        if ($errs) { foreach ($errs as $er) flash('error',$er); redirect('dashboard.php?tab=profile'); }

        $reverify = ($email !== $user['email']) || ($phone !== $user['phone']);
        $wardNoVal = ($wardNo !== '' && ctype_digit($wardNo)) ? (int)$wardNo : null;
        q('UPDATE users SET name=?,email=?,phone=?,gender=?,date_of_birth=?,blood_group=?,'
          . 'district=?,upazila=?,union_name=?,ward_no=?,address=?'
          . ($reverify ? ',email_verified_at=NULL' : '') . ' WHERE id=?',
          [$name,$email,$phone,$gender,$dob,$bg,$district,($upazila?:null),
           ($unionName?:null),$wardNoVal,($address?:null),$uid]);
        if ($reverify) { otp_issue($uid,$email,'verify'); flash('info',t('profile_email_reverify')); redirect('verify_email.php'); }
        flash('success',t('profile_saved')); redirect('dashboard.php?tab=profile');
    }

    if ($action === 'privacy') {
        q('UPDATE users SET show_phone=?, show_address=?, is_available=? WHERE id=?',
          [isset($_POST['show_phone'])?1:0, isset($_POST['show_address'])?1:0, isset($_POST['is_available'])?1:0, $uid]);
        flash('success',t('privacy_saved')); redirect('dashboard.php?tab=privacy');
    }

    if ($action === 'save_donation') {
        $donId=(int)($_POST['donation_id']??0); $date=trim($_POST['donation_date']??'');
        $loc=trim($_POST['location']??''); $note=trim($_POST['note']??'');
        $d=DateTime::createFromFormat('Y-m-d',$date);
        if (!$d || $d->format('Y-m-d')!==$date || $date>$today) { flash('error',t('err_donation_future')); redirect('dashboard.php?tab=donations'); }
        if ($donId>0) {
            if (row('SELECT id FROM donations WHERE id=? AND user_id=?',[$donId,$uid])) {
                q('UPDATE donations SET donation_date=?,location=?,note=? WHERE id=? AND user_id=?',[$date,($loc?:null),($note?:null),$donId,$uid]);
                recompute_last_donation($uid); flash('success',t('donation_updated'));
            }
        } else {
            $maxR=row('SELECT MAX(donation_date) AS m FROM donations WHERE user_id=?',[$uid]);
            if (!empty($maxR['m']) && $date<$maxR['m']) { flash('error',t('err_donation_order')); redirect('dashboard.php?tab=donations'); }
            q('INSERT INTO donations (user_id,donation_date,location,note) VALUES (?,?,?,?)',[$uid,$date,($loc?:null),($note?:null)]);
            recompute_last_donation($uid); flash('success',t('donation_added'));
        }
        redirect('dashboard.php?tab=donations');
    }
    if ($action === 'delete_donation') {
        q('DELETE FROM donations WHERE id=? AND user_id=?',[(int)($_POST['donation_id']??0),$uid]);
        recompute_last_donation($uid); flash('success',t('donation_deleted')); redirect('dashboard.php?tab=donations');
    }

    if ($action === 'avatar') {
        if (!rate_limit('avatar', 10, 3600)) {
            flash('error', t('err_upload_ratelimited'));
            redirect('dashboard.php?tab=profile');
        }
        $res = avatar_upload($_FILES['avatar'] ?? [], $user['avatar'] ?? null);
        if ($res['ok']) {
            q('UPDATE users SET avatar=? WHERE id=?', [$res['filename'], $uid]);
            flash('success', t('avatar_updated'));
        } else {
            flash('error', $res['error'] ?? t('err_upload_failed'));
        }
        redirect('dashboard.php?tab=profile');
    }

    if ($action === 'avatar_remove') {
        avatar_delete($user['avatar'] ?? null);
        q('UPDATE users SET avatar=NULL WHERE id=?', [$uid]);
        flash('success', t('avatar_removed'));
        redirect('dashboard.php?tab=profile');
    }

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $me      = row('SELECT password_hash FROM users WHERE id=?', [$uid]);

        if (!rate_limit('pwchange', 5, 900)) {
            flash('error', t('err_pw_ratelimited'));
        } elseif (!$me || !password_verify($current, $me['password_hash'])) {
            flash('error', t('err_pw_current_wrong'));
        } elseif (strlen($new) < 8) {
            flash('error', t('err_password_short'));
        } elseif ($new !== $confirm) {
            flash('error', t('err_pw_mismatch'));
        } elseif ($new === $current) {
            flash('error', t('err_pw_same'));
        } else {
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            q('UPDATE users SET password_hash=? WHERE id=?', [$newHash, $uid]);
            remember_password_fingerprint($newHash); // other devices get signed out, this one stays
            flash('success', t('pw_changed'));
        }
        redirect('dashboard.php?tab=security');
    }

    if ($action === 'delete_account') {
        $confirmPw   = (string)($_POST['delete_password'] ?? '');
        $confirmText = trim($_POST['delete_confirm'] ?? '');
        $me          = row('SELECT password_hash FROM users WHERE id=?', [$uid]);

        if (!$me || !password_verify($confirmPw, $me['password_hash'])) {
            flash('error', t('err_pw_current_wrong'));
            redirect('dashboard.php?tab=security');
        }
        if (strtoupper($confirmText) !== 'DELETE') {
            flash('error', t('err_delete_confirm'));
            redirect('dashboard.php?tab=security');
        }
        if ($user['role'] === 'admin') {
            flash('error', t('err_delete_admin'));
            redirect('dashboard.php?tab=security');
        }
        avatar_delete($user['avatar'] ?? null);
        q('DELETE FROM users WHERE id=?', [$uid]);   // FKs cascade the rest
        logout_user();
        redirect('home.php?deleted=1');
    }

    if ($action === 'mark_fulfilled') {
        q("UPDATE blood_requests SET status='fulfilled' WHERE id=? AND requester_id=? AND status='open'",[(int)($_POST['request_id']??0),$uid]);
        flash('success',t('req_marked_fulfilled')); redirect('dashboard.php?tab=requests');
    }
    if ($action === 'cancel_request') {
        q("UPDATE blood_requests SET status='cancelled' WHERE id=? AND requester_id=? AND status='open'",[(int)($_POST['request_id']??0),$uid]);
        flash('success',t('req_cancelled')); redirect('dashboard.php?tab=requests');
    }
}
