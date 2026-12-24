<?php
$pageTitle = 'Admin Portal';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/event_helpers.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/booking_schedule.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (empty($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
  header('Location: login.php');
  exit();
}

$allowedStatuses = ['Pending', 'Confirmed', 'Rescheduled', 'Completed', 'Cancelled', 'Rejected'];
$serviceCategories = ['Photography', 'Videography', 'Video Podcasting'];
$portfolioCategories = ['Photography', 'Videography', 'Video Podcasting', 'Events'];
$statusMessage = $_SESSION['admin_status_message'] ?? '';
unset($_SESSION['admin_status_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_service']) || isset($_POST['delete_service']) || isset($_POST['toggle_service']))) {
  $message = '';

  if (!hash_equals($_SESSION['admin_status_csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
    $message = 'The form expired. Please try the service update again.';
  } elseif (!$pdo) {
    $message = 'The database is unavailable. The service was not changed.';
  } elseif (isset($_POST['delete_service'])) {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    try {
      $imageStmt = $pdo->prepare('SELECT image_url FROM services WHERE id = ?');
      $imageStmt->execute([$serviceId]);
      $serviceImage = $imageStmt->fetchColumn() ?: null;
      $stmt = $pdo->prepare('DELETE FROM services WHERE id = ?');
      $stmt->execute([$serviceId]);
      if ($stmt->rowCount()) {
        if (is_string($serviceImage) && strpos($serviceImage, 'assets/images/services/') === 0) {
          $imageFullPath = __DIR__ . '/' . $serviceImage;
          if (is_file($imageFullPath)) @unlink($imageFullPath);
        }
        $message = 'Service deleted.';
      } else {
        $message = 'That service was not found.';
      }
    } catch (PDOException $e) {
      $message = 'The service could not be deleted.';
    }
  } elseif (isset($_POST['toggle_service'])) {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    try {
      $stmt = $pdo->prepare('UPDATE services SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
      $stmt->execute([$serviceId]);
      $message = $stmt->rowCount() ? 'Service availability updated.' : 'That service was not found.';
    } catch (PDOException $e) {
      $message = 'The service availability could not be changed.';
    }
  } else {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $tagline = trim($_POST['tagline'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = filter_var($_POST['starting_price'] ?? '', FILTER_VALIDATE_FLOAT);
    $duration = trim($_POST['duration_label'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $imageUrl = null;
    $existingImageUrl = null;

    if ($serviceId > 0) {
      $existingStmt = $pdo->prepare('SELECT image_url FROM services WHERE id = ?');
      $existingStmt->execute([$serviceId]);
      $existingImageUrl = $existingStmt->fetchColumn() ?: null;
      $imageUrl = $existingImageUrl;
    }

    $upload = $_FILES['service_image'] ?? null;
    $uploadedImagePath = null;
    if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
      if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        $message = 'The selected image could not be uploaded. Please try again.';
      } elseif ($upload['size'] > 8 * 1024 * 1024) {
        $message = 'Choose an image no larger than 8 MB.';
      } else {
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mimeType])) {
          $message = 'Upload a JPEG, PNG, or WebP image.';
        } else {
          $uploadDirectory = __DIR__ . '/assets/images/services';
          if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            $message = 'The service image folder could not be created.';
          } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
            $uploadedImagePath = 'assets/images/services/' . $filename;
            if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/' . $uploadedImagePath)) {
              $uploadedImagePath = null;
              $message = 'The image could not be saved. Check folder permissions and try again.';
            } else {
              $imageUrl = $uploadedImagePath;
            }
          }
        }
      }
    }

    if ($name === '' || strlen($name) > 120 || !in_array($category, $serviceCategories, true) || $price === false || $price < 0 || strlen($tagline) > 255) {
      $message = 'Enter a valid service name, category, tagline, and starting price.';
      if ($uploadedImagePath) {
        $uploadedFullPath = __DIR__ . '/' . $uploadedImagePath;
        if (is_file($uploadedFullPath)) @unlink($uploadedFullPath);
      }
    } elseif ($message !== '') {
      if ($uploadedImagePath) {
        $uploadedFullPath = __DIR__ . '/' . $uploadedImagePath;
        if (is_file($uploadedFullPath)) @unlink($uploadedFullPath);
      }
    } else {
      try {
        if ($serviceId > 0) {
          $stmt = $pdo->prepare('UPDATE services SET name = ?, category = ?, tagline = ?, description = ?, starting_price = ?, currency = ?, duration_label = ?, image_url = ?, is_active = ? WHERE id = ?');
          $stmt->execute([$name, $category, $tagline ?: null, $description, $price, 'GH₵', $duration ?: null, $imageUrl ?: null, $isActive, $serviceId]);
          if ($uploadedImagePath && $existingImageUrl && strpos($existingImageUrl, 'assets/images/services/') === 0) {
            $oldFullPath = __DIR__ . '/' . $existingImageUrl;
            if (is_file($oldFullPath)) @unlink($oldFullPath);
          }
          $message = 'Service updated.';
        } else {
          $baseSlug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)), '-') ?: 'service';
          $slug = $baseSlug;
          $suffix = 2;
          $slugStmt = $pdo->prepare('SELECT id FROM services WHERE slug = ?');
          while (true) {
            $slugStmt->execute([$slug]);
            if (!$slugStmt->fetchColumn()) break;
            $slug = $baseSlug . '-' . $suffix++;
          }
          $stmt = $pdo->prepare('INSERT INTO services (slug, name, category, tagline, description, starting_price, currency, duration_label, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
          $stmt->execute([$slug, $name, $category, $tagline ?: null, $description, $price, 'GH₵', $duration ?: null, $imageUrl ?: null, $isActive]);
          $message = 'Service added.';
        }
      } catch (PDOException $e) {
        if ($uploadedImagePath) {
          $uploadedFullPath = __DIR__ . '/' . $uploadedImagePath;
          if (is_file($uploadedFullPath)) @unlink($uploadedFullPath);
        }
        $message = 'The service could not be saved.';
      }
    }
  }

  $_SESSION['admin_status_message'] = $message;
  header('Location: admin.php#services');
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_event']) || isset($_POST['delete_event']) || isset($_POST['mark_event_completed']) || isset($_POST['publish_event_portfolio']))) {
  $message = '';
  $newEventFiles = [];
  $safeEventDelete = static function ($path) {
    if (!is_string($path) || strpos($path, 'assets/images/events/') !== 0) return;
    $full = __DIR__ . '/' . $path;
    if (is_file($full)) @unlink($full);
  };

  if (!hash_equals($_SESSION['admin_status_csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
    $message = 'The form expired. Refresh and try again.';
  } elseif (!$pdo) {
    $message = 'The database is unavailable.';
  } else {
    try {
      if (isset($_POST['delete_event'])) {
        $id = (int)($_POST['event_id'] ?? 0);
        $q = $pdo->prepare('SELECT banner_image FROM events WHERE id = ?'); $q->execute([$id]); $banner = $q->fetchColumn();
        $q = $pdo->prepare('DELETE FROM events WHERE id = ?'); $q->execute([$id]);
        if ($q->rowCount()) { if ($banner) $safeEventDelete($banner); $message = 'Event deleted.'; } else $message = 'Event not found.';
      } elseif (isset($_POST['mark_event_completed'])) {
        $id = (int)($_POST['event_id'] ?? 0);
        $q = $pdo->prepare("UPDATE events SET manual_completed = 1, status = 'completed' WHERE id = ?"); $q->execute([$id]);
        $message = $q->rowCount() ? 'Event marked as completed.' : 'Event not found.';
      } elseif (isset($_POST['publish_event_portfolio'])) {
        $eventId = (int)($_POST['event_id'] ?? 0);
        $description = trim($_POST['portfolio_description'] ?? '');
        $videoLinks = trim($_POST['portfolio_video_links'] ?? '');
        $newPortfolioFiles = [];

        $safePortfolioDelete = static function ($path) use (&$newPortfolioFiles) {
          if (!is_string($path) || strpos($path, 'assets/images/portfolio/') !== 0) return;
          $full = __DIR__ . '/' . $path;
          if (is_file($full)) @unlink($full);
        };

        $uploadImage = static function ($file, $kind) use (&$newPortfolioFiles) {
          if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
          if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('An image upload failed.');
          $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
          $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
          if (!isset($types[$mime]) || $file['size'] > 8 * 1024 * 1024) throw new RuntimeException('Use JPEG, PNG or WebP images no larger than 8 MB.');
          $folder = $kind === 'cover' ? 'covers' : 'gallery';
          $dir = __DIR__ . '/assets/images/portfolio/' . $folder;
          if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Could not create the portfolio upload folder.');
          $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
          $path = 'assets/images/portfolio/' . $folder . '/' . $name;
          if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) throw new RuntimeException('Could not save the uploaded image.');
          $newPortfolioFiles[] = $path;
          return $path;
        };

        $uploadVideo = static function ($file) use (&$newPortfolioFiles) {
          if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
          if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('A video upload failed.');
          $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
          $types = ['video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov'];
          if (!isset($types[$mime]) || $file['size'] > 50 * 1024 * 1024) throw new RuntimeException('Use MP4, WebM or MOV videos no larger than 50 MB.');
          $dir = __DIR__ . '/assets/images/portfolio/videos';
          if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Could not create the portfolio video folder.');
          $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
          $path = 'assets/images/portfolio/videos/' . $name;
          if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) throw new RuntimeException('Could not save the uploaded video.');
          $newPortfolioFiles[] = $path;
          return $path;
        };

        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT * FROM events WHERE id = ?'); $q->execute([$eventId]);
        $event = $q->fetch(PDO::FETCH_ASSOC);
        if (!$event) throw new RuntimeException('That event was not found.');

        $q = $pdo->prepare('SELECT * FROM portfolio WHERE event_id = ?'); $q->execute([$eventId]);
        $existingProject = $q->fetch(PDO::FETCH_ASSOC);

        $coverPath = $uploadImage($_FILES['portfolio_cover'] ?? null, 'cover');
        if (!$coverPath && !$existingProject) throw new RuntimeException('Choose a cover photograph for this event portfolio project.');

        if ($existingProject) {
          $projectId = (int)$existingProject['id'];
          $slug = $existingProject['slug'] ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', $event['title'])) . '-' . $projectId;
          $q = $pdo->prepare('UPDATE portfolio SET title=?, slug=?, category=?, client_name=?, location=?, cover_image=?, description=?, status=?, event_id=? WHERE id=?');
          $q->execute([$event['title'],$slug,'Events','Denzil Media',$event['location'],$coverPath ?: $existingProject['cover_image'],$description ?: $existingProject['description'],'published',$eventId,$projectId]);
        } else {
          $slugBase = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $event['title'])), '-') ?: 'event';
          $slug = $slugBase; $suffix = 2;
          $slugCheck = $pdo->prepare('SELECT id FROM portfolio WHERE slug = ?');
          while (true) { $slugCheck->execute([$slug]); if (!$slugCheck->fetchColumn()) break; $slug = $slugBase . '-' . $suffix++; }
          $q = $pdo->prepare('INSERT INTO portfolio (event_id,title,slug,category,client_name,location,cover_image,description,is_featured,status) VALUES (?,?,?,?,?,?,?,?,?,?)');
          $q->execute([$eventId,$event['title'],$slug,'Events','Denzil Media',$event['location'],$coverPath,$description ?: null,0,'published']);
          $projectId = (int)$pdo->lastInsertId();
        }

        $gallery = $_FILES['portfolio_gallery'] ?? null;
        if ($gallery && is_array($gallery['name'] ?? null)) {
          foreach ($gallery['name'] as $i=>$unused) {
            if (($gallery['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file=['name'=>$gallery['name'][$i],'type'=>$gallery['type'][$i],'tmp_name'=>$gallery['tmp_name'][$i],'error'=>$gallery['error'][$i],'size'=>$gallery['size'][$i]];
            $path=$uploadImage($file,'gallery');
            $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'image', ?, 0)"); $q->execute([$projectId,$path]);
          }
        }

        $videos = $_FILES['portfolio_videos'] ?? null;
        if ($videos && is_array($videos['name'] ?? null)) {
          foreach ($videos['name'] as $i=>$unused) {
            if (($videos['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file=['name'=>$videos['name'][$i],'type'=>$videos['type'][$i],'tmp_name'=>$videos['tmp_name'][$i],'error'=>$videos['error'][$i],'size'=>$videos['size'][$i]];
            $path=$uploadVideo($file);
            $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'video', ?, 0)"); $q->execute([$projectId,$path]);
          }
        }

        foreach (preg_split('/\r\n|\r|\n/', $videoLinks) as $url) {
          $url=trim($url); if ($url==='') continue;
          if (!filter_var($url,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)) throw new RuntimeException('Every video link must be a valid http or https URL.');
          $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'video', ?, 0)"); $q->execute([$projectId,$url]);
        }

        $pdo->commit();
        if ($coverPath && $existingProject && strpos($existingProject['cover_image'],'assets/images/portfolio/')===0 && is_file(__DIR__.'/'.$existingProject['cover_image'])) @unlink(__DIR__.'/'.$existingProject['cover_image']);
        $message = $existingProject ? 'Linked event portfolio project updated.' : 'Event published to the portfolio successfully.';
      } else {
        $id = (int)$_POST['event_id'];
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date = $_POST['event_start_date'] ?? '';
        $time = trim($_POST['event_time'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $price = filter_var($_POST['price'] ?? '0', FILTER_VALIDATE_FLOAT);
        $capacity = (int)($_POST['capacity'] ?? 0);
        $status = $_POST['status'] ?? 'upcoming';
        if ($title === '' || $location === '' || !$date || $price === false || $price < 0 || $capacity < 0 || !in_array($status,['upcoming','ongoing','completed','cancelled'],true)) throw new RuntimeException('Enter valid event details, date, location, price and capacity.');

        $banner = null;
        $upload = $_FILES['banner_image'] ?? null;
        if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
          if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) throw new RuntimeException('The banner upload failed.');
          $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
          $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
          if (!isset($types[$mime]) || $upload['size'] > 8 * 1024 * 1024) throw new RuntimeException('Use JPEG, PNG or WebP banners no larger than 8 MB.');
          $dir = __DIR__ . '/assets/images/events';
          if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Could not create the event upload folder.');
          $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
          $banner = 'assets/images/events/' . $filename;
          if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/' . $banner)) throw new RuntimeException('Could not save the banner image.');
          $newEventFiles[] = $banner;
        }

        if ($id > 0) {
          $q = $pdo->prepare('SELECT banner_image FROM events WHERE id = ?'); $q->execute([$id]); $oldBanner = $q->fetchColumn();
          $q = $pdo->prepare("UPDATE events SET title=?, summary=?, description=?, event_date=?, event_start_date=?, event_time=?, location=?, price=?, capacity=?, banner_image=?, status=?, manual_completed=? WHERE id=?");
          $manual = $status === 'completed' ? 1 : 0;
          $q->execute([$title,$summary ?: null,$description ?: null,date('F d, Y',strtotime($date)),$date,$time ?: null,$location,$price,$capacity,$banner ?: $oldBanner,$status,$manual,$id]);
          if ($banner && $oldBanner && $oldBanner !== $banner) $safeEventDelete($oldBanner);
          $message = 'Event updated.';
        } else {
          $q = $pdo->prepare("INSERT INTO events (title,summary,description,event_date,event_start_date,event_time,location,price,capacity,registered_count,banner_image,status,manual_completed) VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?)");
          $q->execute([$title,$summary ?: null,$description ?: null,date('F d, Y',strtotime($date)),$date,$time ?: null,$location,$price,$capacity,$banner ?: null,$status,$status === 'completed' ? 1 : 0]);
          $newEventId = (int)$pdo->lastInsertId();
          $message = 'Event created.';

          if ($status === 'upcoming' && $date > date('Y-m-d')) {
            try {
              $delivery = denzilSendUpcomingEventAnnouncement($pdo, [
                'title' => $title,
                'event_date' => date('F d, Y', strtotime($date)),
                'event_time' => $time,
                'location' => $location,
                'price' => $price,
                'capacity' => $capacity,
                'summary' => $summary,
              ], $newEventId);

              if ($delivery['total'] === 0) {
                $message = 'Event created. No opted-in client accounts were found to notify.';
              } elseif ($delivery['failed'] === 0) {
                $message = 'Event created. Announcement emails sent to ' . $delivery['sent'] . ' opted-in client account(s).';
              } else {
                $message = 'Event created. Announcement emails sent to ' . $delivery['sent'] . ' of ' . $delivery['total'] . ' opted-in client accounts; some could not be sent. Check logs/mail.log.';
              }

              if ($delivery['total'] > 0 && !$delivery['link_included']) {
                $message .= ' Set SITE_URL in .env to include the event registration link.';
              }
            } catch (Throwable $e) {
              error_log('Upcoming event announcement failed for event ' . $newEventId . ': ' . $e->getMessage());
              denzilMailLog('Upcoming event announcement could not be completed for event ID ' . $newEventId . ': ' . $e->getMessage());
              $message = 'Event created, but client announcement emails could not be completed. Check logs/mail.log.';
            }
          } elseif ($status === 'upcoming') {
            $message = 'Event created. Notifications are sent only for future event dates.';
          }
        }
      }
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      foreach ($newEventFiles as $path) $safeEventDelete($path);
      $message = $e instanceof RuntimeException ? $e->getMessage() : 'The event operation could not be completed.';
    }
  }
  $_SESSION['admin_status_message'] = $message;
  header('Location: admin.php#events'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_portfolio']) || isset($_POST['delete_portfolio']))) {
  $message = '';
  $newFiles = [];
  $safeDelete = static function ($path) {
    if (!is_string($path) || $path === '' || strpos($path, 'assets/images/portfolio/') !== 0) return;
    $full = __DIR__ . '/' . $path;
    $base = realpath(__DIR__ . '/assets/images/portfolio');
    $real = realpath($full);
    if ($base && $real && strpos($real, $base . DIRECTORY_SEPARATOR) === 0 && is_file($real)) @unlink($real);
  };
  $makeSlug = static function ($title) use ($pdo) {
    $base = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title)), '-') ?: 'project';
    $slug = $base; $n = 2;
    $q = $pdo->prepare('SELECT id FROM portfolio WHERE slug = ?');
    while (true) { $q->execute([$slug]); if (!$q->fetchColumn()) return $slug; $slug = $base . '-' . $n++; }
  };
  $uploadOne = static function ($file, $kind) use (&$newFiles) {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('One of the uploads failed. Please try again.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = $kind === 'video'
      ? ['video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov']
      : ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $limit = $kind === 'video' ? 50 * 1024 * 1024 : 8 * 1024 * 1024;
    if (!isset($types[$mime]) || $file['size'] > $limit) throw new RuntimeException($kind === 'video' ? 'Videos must be MP4, WebM or MOV and no larger than 50 MB.' : 'Images must be JPEG, PNG or WebP and no larger than 8 MB.');
    $folder = $kind === 'video' ? 'videos' : ($kind === 'cover' ? 'covers' : 'gallery');
    $dir = __DIR__ . '/assets/images/portfolio/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Could not create the portfolio upload folder.');
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $relative = 'assets/images/portfolio/' . $folder . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $relative)) throw new RuntimeException('Could not save an uploaded file. Check folder permissions.');
    $newFiles[] = $relative;
    return $relative;
  };

  if (!hash_equals($_SESSION['admin_status_csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
    $message = 'The form expired. Please refresh and try again.';
  } elseif (!$pdo) {
    $message = 'The database is unavailable. The portfolio was not changed.';
  } else {
    try {
      if (isset($_POST['delete_portfolio'])) {
        $id = (int)$_POST['portfolio_id'];
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT cover_image FROM portfolio WHERE id = ? FOR UPDATE'); $q->execute([$id]);
        $cover = $q->fetchColumn();
        if ($cover === false) throw new RuntimeException('That project was not found.');
        $q = $pdo->prepare('SELECT media_url FROM portfolio_media WHERE project_id = ?'); $q->execute([$id]);
        $mediaPaths = $q->fetchAll(PDO::FETCH_COLUMN);
        $q = $pdo->prepare('DELETE FROM portfolio WHERE id = ?'); $q->execute([$id]);
        $pdo->commit();
        $safeDelete($cover); foreach ($mediaPaths as $p) $safeDelete($p);
        $message = 'Project and its uploaded media deleted.';
      } else {
        $id = (int)$_POST['portfolio_id'];
        $title = trim($_POST['title'] ?? ''); $category = $_POST['category'] ?? '';
        $client = trim($_POST['client_name'] ?? ''); $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'draft'; $featured = isset($_POST['is_featured']) ? 1 : 0;
        $videoLinks = trim($_POST['video_links'] ?? '');
        if ($title === '' || strlen($title) > 200 || !in_array($category, $portfolioCategories, true) || strlen($client)>150 || strlen($location)>150 || !in_array($status,['draft','published'],true)) throw new RuntimeException('Check the project title, category, client, location and publication status.');
        $q = $pdo->prepare('SELECT * FROM portfolio WHERE id = ?'); $q->execute([$id]); $existing = $id ? $q->fetch(PDO::FETCH_ASSOC) : null;
        if ($id && !$existing) throw new RuntimeException('That project could not be found.');
        $cover = $uploadOne($_FILES['cover_image'] ?? null, 'cover');
        if (!$cover && !$existing) throw new RuntimeException('Please choose a cover image for this project.');
        if ($featured && $status === 'published') {
          $q = $pdo->prepare("SELECT COUNT(*) FROM portfolio WHERE category = ? AND is_featured = 1 AND status = 'published' AND id <> ?");
          $q->execute([$category, $id]);
          if ((int)$q->fetchColumn() >= 3) throw new RuntimeException('This category already has three featured published projects. Unfeature another project first.');
        }
        $pdo->beginTransaction();
        if ($existing) {
          $slug = $existing['slug'] ?: $makeSlug($title);
          $q = $pdo->prepare('UPDATE portfolio SET title=?, slug=?, category=?, client_name=?, location=?, cover_image=?, description=?, is_featured=?, status=? WHERE id=?');
          $q->execute([$title,$slug,$category,$client ?: null,$location ?: null,$cover ?: $existing['cover_image'],$description ?: null,$featured,$status,$id]);
          $projectId = $id;
        } else {
          $slug = $makeSlug($title);
          $q = $pdo->prepare('INSERT INTO portfolio (title,slug,category,client_name,location,cover_image,description,is_featured,status) VALUES (?,?,?,?,?,?,?,?,?)');
          $q->execute([$title,$slug,$category,$client ?: null,$location ?: null,$cover,$description ?: null,$featured,$status]);
          $projectId = (int)$pdo->lastInsertId();
        }
        // Remove selected existing gallery records.
        foreach (($_POST['remove_media'] ?? []) as $mediaId) {
          $q = $pdo->prepare('SELECT media_url FROM portfolio_media WHERE id=? AND project_id=?'); $q->execute([(int)$mediaId,$projectId]);
          $path = $q->fetchColumn();
          if ($path !== false) { $d=$pdo->prepare('DELETE FROM portfolio_media WHERE id=?'); $d->execute([(int)$mediaId]); $safeDelete($path); }
        }
        // Add gallery image uploads.
        $gallery = $_FILES['gallery_images'] ?? null;
        if ($gallery && is_array($gallery['name'] ?? null)) {
          foreach ($gallery['name'] as $i=>$unused) {
            if (($gallery['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file=['name'=>$gallery['name'][$i],'type'=>$gallery['type'][$i],'tmp_name'=>$gallery['tmp_name'][$i],'error'=>$gallery['error'][$i],'size'=>$gallery['size'][$i]];
            $path=$uploadOne($file,'image');
            $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'image', ?, 0)");
            $q->execute([$projectId,$path]);
          }
        }
        // Optional uploaded video files.
        $videos = $_FILES['video_files'] ?? null;
        if ($videos && is_array($videos['name'] ?? null)) {
          foreach ($videos['name'] as $i=>$unused) {
            if (($videos['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file=['name'=>$videos['name'][$i],'type'=>$videos['type'][$i],'tmp_name'=>$videos['tmp_name'][$i],'error'=>$videos['error'][$i],'size'=>$videos['size'][$i]];
            $path=$uploadOne($file,'video');
            $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'video', ?, 0)");
            $q->execute([$projectId,$path]);
          }
        }
        // Accept one video URL per line (YouTube/Vimeo or direct video URL).
        foreach (preg_split('/\r\n|\r|\n/', $videoLinks) as $url) {
          $url=trim($url); if ($url==='') continue;
          if (!filter_var($url,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)) throw new RuntimeException('Every video link must be a valid http or https URL.');
          $q=$pdo->prepare("INSERT INTO portfolio_media (project_id,media_type,media_url,sort_order) VALUES (?, 'video', ?, 0)");
          $q->execute([$projectId,$url]);
        }
        $pdo->commit();
        if ($cover && $existing) $safeDelete($existing['cover_image']);
        $message = $existing ? 'Project updated successfully.' : 'Project added successfully.';
      }
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      foreach ($newFiles as $path) $safeDelete($path);
      $message = $e instanceof RuntimeException ? $e->getMessage() : 'The project could not be saved. Check your database and upload settings.';
    }
  }
  $_SESSION['admin_status_message'] = $message;
  header('Location: admin.php#portfolio'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  $newStatus = $_POST['new_status'] ?? '';
  $csrfToken = $_POST['csrf_token'] ?? '';

  if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_status_csrf'] ?? '', $csrfToken)) {
    $_SESSION['admin_status_message'] = 'The form expired. Please try the update again.';
  } elseif (!$pdo) {
    $_SESSION['admin_status_message'] = 'The database is unavailable. The booking status was not changed.';
  } elseif ($bookingId === false || !is_string($newStatus) || !in_array($newStatus, $allowedStatuses, true)) {
    $_SESSION['admin_status_message'] = 'Select a valid booking and status.';
  } else {
    $bookingForEmail = null;
    try {
      $pdo->beginTransaction();
      $check = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
      $check->execute([$bookingId]);
      $booking = $check->fetch(PDO::FETCH_ASSOC);
      if (!$booking) {
        $pdo->rollBack();
        $_SESSION['admin_status_message'] = 'That booking was not found. Refresh the page and try again.';
      } else {
        $oldStatus = $booking['status'] ?? 'Pending';
        $conflict = null;
        $occupyingStatuses = ['Pending', 'Confirmed', 'Rescheduled'];

        if ($oldStatus !== $newStatus && in_array($newStatus, $occupyingStatuses, true)) {
          denzilLockBookingDate($pdo, $booking['booking_date']);
          $serviceId = isset($booking['service_id']) ? (int)$booking['service_id'] : null;
          if ($serviceId !== null) {
            $serviceLock = $pdo->prepare('SELECT id FROM services WHERE id = ? FOR UPDATE');
            $serviceLock->execute([$serviceId]);
            if (!$serviceLock->fetchColumn()) {
              $serviceId = null;
            }
          }

          $timeWindow = denzilBookingTimeWindows()[$booking['time_slot']] ?? null;
          $startTime = $booking['start_time'] ?: ($timeWindow['start'] ?? '00:00:00');
          $endTime = $booking['end_time'] ?: ($timeWindow['end'] ?? '23:59:59');
          $conflict = denzilFindBookingConflict($pdo, $serviceId, $booking['booking_date'], $startTime, $endTime, $bookingId);
        }

        if ($conflict) {
          $pdo->rollBack();
          $conflictTime = $conflict['start_time'] && $conflict['end_time']
            ? denzilFormatBookingTime($conflict['start_time']) . '–' . denzilFormatBookingTime($conflict['end_time'])
            : $conflict['time_slot'];
          $_SESSION['admin_status_message'] = 'Status not changed: this booking conflicts with ' . $conflict['booking_ref'] . ' on ' . $conflict['booking_date'] . ' (' . $conflictTime . '). Resolve that booking first.';
        } else {
          $stmt = $pdo->prepare('UPDATE bookings SET status = ?, admin_seen_at = COALESCE(admin_seen_at, NOW()) WHERE id = ?');
          $stmt->execute([$newStatus, $bookingId]);
          $pdo->commit();
          $booking['status'] = $newStatus;
          $bookingForEmail = $oldStatus !== $newStatus
            && in_array($newStatus, ['Confirmed', 'Rescheduled', 'Cancelled', 'Rejected'], true)
            ? $booking
            : null;
          $_SESSION['admin_status_message'] = 'Booking status updated to ' . $newStatus . '.';
        }
      }
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      denzilMailLog('Booking status update failed: ' . $e->getMessage());
      $_SESSION['admin_status_message'] = 'The booking status could not be updated. Please check the database and try again.';
    }

    if ($bookingForEmail) {
      denzilSendBookingEmail($bookingForEmail['client_email'], $bookingForEmail['client_name'], 'Booking ' . strtolower($newStatus) . ' - ' . $bookingForEmail['booking_ref'], $bookingForEmail, false);
    }
  }

  header('Location: admin.php');
  exit();
}

if (empty($_SESSION['admin_status_csrf'])) {
  $_SESSION['admin_status_csrf'] = bin2hex(random_bytes(32));
}

$bookings = [];
$bookingLoadError = '';
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM bookings ORDER BY id DESC");
        $bookings = $stmt->fetchAll();
  } catch (PDOException $e) {
    $bookingLoadError = 'Bookings could not be loaded from the database.';
    }
} else {
  $bookingLoadError = 'The database is unavailable. Bookings cannot be loaded or updated.';
}

$totalRevenue = array_reduce($bookings, function($carry, $b) {
    return $carry + (float)$b['total_amount'];
}, 0);

$services = [];
$serviceLoadError = '';
if ($pdo) {
  try {
    $services = $pdo->query('SELECT * FROM services ORDER BY id DESC')->fetchAll();
  } catch (PDOException $e) {
    $serviceLoadError = 'Services could not be loaded. Check that the services table exists.';
  }
} else {
  $serviceLoadError = 'The database is unavailable. Services cannot be loaded or updated.';
}

$editingService = null;
$editServiceId = (int)($_GET['edit_service'] ?? 0);
if ($editServiceId > 0) {
  foreach ($services as $service) {
    if ((int)$service['id'] === $editServiceId) {
      $editingService = $service;
      break;
    }
  }
}

$events = [];
$eventLoadError = '';
$eventRegistrations = [];
if ($pdo) {
  try {
    $events = $pdo->query('SELECT * FROM events ORDER BY COALESCE(event_start_date, STR_TO_DATE(event_date, "%M %d, %Y"), CURDATE()) ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $eventRows = $pdo->query('SELECT * FROM event_registrations ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($eventRows as $registration) $eventRegistrations[(int)$registration['event_id']][] = $registration;
  } catch (PDOException $e) {
    $eventLoadError = 'Events could not be loaded.';
  }
} else {
  $eventLoadError = 'The database is unavailable.';
}

$editingEvent = null;
$editEventId = (int)($_GET['edit_event'] ?? 0);
foreach ($events as $event) {
  if ((int)$event['id'] === $editEventId) { $editingEvent = $event; break; }
}

$portfolioItems = [];
$mediaByProject = [];
$portfolioLoadError = '';
if ($pdo) {
  try {
    $portfolioItems = $pdo->query('SELECT * FROM portfolio ORDER BY id DESC')->fetchAll();
    $mediaByProject = [];
    $mediaRows = $pdo->query('SELECT * FROM portfolio_media ORDER BY sort_order, id')->fetchAll();
    foreach ($mediaRows as $mediaRow) $mediaByProject[(int)$mediaRow['project_id']][] = $mediaRow;
  } catch (PDOException $e) {
    $portfolioLoadError = 'Portfolio items could not be loaded. Check that the portfolio table exists.';
  }
} else {
  $portfolioLoadError = 'The database is unavailable. Portfolio items cannot be loaded or updated.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;">
    <div>
      <span class="section-tag">Admin Control</span>
      <h1 class="section-title" style="margin-bottom:4px;">Operations Center</h1>
      <p class="section-desc">Manage clients, bookings, and financial performance in Ghana Cedis.</p>
    </div>
    <div id="booking-notification" style="position:relative;margin-left:auto;margin-bottom:16px;width:max-content;">
      <button id="booking-bell" type="button" aria-label="Booking notifications" aria-expanded="false" style="position:relative;border:1px solid var(--border);background:var(--bg-card);color:#fff;border-radius:8px;padding:10px 12px;cursor:pointer;font-size:18px;">
        &#128276;
        <span id="booking-unread-count" style="display:none;position:absolute;top:-7px;right:-7px;min-width:20px;height:20px;border-radius:10px;background:#ef4444;color:#fff;font-size:11px;font-weight:800;text-align:center;line-height:20px;">0</span>
      </button>
      <div id="booking-notification-panel" style="display:none;position:absolute;right:0;top:46px;width:min(360px,calc(100vw - 32px));z-index:50;background:var(--bg-card);border:1px solid var(--border);border-radius:10px;padding:12px;box-shadow:0 16px 40px rgba(0,0,0,.35);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;"><strong style="color:#fff;">Recent bookings</strong><button id="mark-bookings-read" type="button" class="btn-secondary" style="padding:6px 8px;font-size:11px;">Mark all read</button></div>
        <div id="booking-notification-list" style="display:grid;gap:8px;"></div>
      </div>
    </div>
  </div>

  <?php if ($statusMessage): ?>
    <div role="status" style="padding:12px 16px;margin-bottom:20px;border:1px solid var(--border);border-radius:8px;color:#fff;background:var(--bg-card);">
      <?php echo htmlspecialchars($statusMessage); ?>
    </div>
  <?php endif; ?>

  <?php if ($bookingLoadError): ?>
    <div role="alert" style="padding:12px 16px;margin-bottom:20px;border:1px solid var(--danger);border-radius:8px;color:var(--danger);background:rgba(239,68,68,0.15);">
      <?php echo htmlspecialchars($bookingLoadError); ?>
    </div>
  <?php endif; ?>

  <!-- Metric blocks -->
  <div class="grid-3" style="margin-bottom:32px;">
    <div class="card" style="padding:20px;">
      <span style="font-size:11px;color:var(--text-sub);text-transform:uppercase;font-weight:400;">Total Pipeline</span>
      <div style="font-size:28px;font-weight:800;color:var(--accent);margin-top:4px;">
        GHS <?php echo number_format($totalRevenue, 2); ?>
      </div>
    </div>

    <div class="card" style="padding:20px;">
      <span style="font-size:11px;color:var(--text-sub);text-transform:uppercase;font-weight:700;">Active Bookings</span>
      <div style="font-size:28px;font-weight:800;color:#fff;margin-top:4px;">
        <?php echo count($bookings); ?> Scheduled
      </div>
    </div>

    <!-- <div class="card" style="padding:20px;">
      <span style="font-size:11px;color:var(--text-sub);text-transform:uppercase;font-weight:700;">Core Currency</span>
      <div style="font-size:28px;font-weight:800;color:#10b981;margin-top:4px;">
        GHS (Ghana Cedis)
      </div>
    </div> -->
  </div>

  <!-- Bookings Manager Table -->
  <div class="card" style="padding:24px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Client Bookings Management</h3>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference</th>
            <th>Client</th>
            <th>Service</th>
            <th>Date / Time</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bookings)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No bookings have been submitted yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($bookings as $b): $statusBadge = denzilBookingStatusBadgeClass((string)($b['status'] ?? '')); $bookingInterval = !empty($b['start_time']) && !empty($b['end_time']) ? denzilFormatBookingTime($b['start_time']) . '–' . denzilFormatBookingTime($b['end_time']) : ($b['time_slot'] ?? 'Time not recorded'); ?>
            <tr<?php echo empty($b['admin_seen_at']) ? ' style="background:rgba(250,204,21,.07);"' : ''; ?>>
              <td><strong style="color:var(--accent);"><?php echo htmlspecialchars($b['booking_ref']); ?></strong><?php if (empty($b['admin_seen_at'])): ?> <span class="badge badge-pending" style="margin-left:6px;">NEW</span><?php endif; ?></td>
              <td>
                <div style="font-weight:600;color:#fff;"><?php echo htmlspecialchars($b['client_name']); ?></div>
                <div style="font-size:11px;color:var(--text-sub);"><?php echo htmlspecialchars($b['client_phone']); ?></div>
              </td>
              <td><?php echo htmlspecialchars($b['service_name']); ?></td>
              <td>
                <div><?php echo htmlspecialchars($b['booking_date']); ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?php echo htmlspecialchars($bookingInterval); ?></div>
                <?php if ((empty($b['service_id']) || empty($b['start_time']) || empty($b['end_time'])) && in_array($b['status'], ['Pending', 'Confirmed', 'Rescheduled'], true)): ?>
                  <span class="badge badge-schedule-review">Schedule review</span>
                <?php endif; ?>
              </td>
              <td><strong>GHS <?php echo number_format((float)$b['total_amount'], 2); ?></strong></td>
              <td>
                <span class="badge <?php echo htmlspecialchars($statusBadge); ?>">
                  <?php echo htmlspecialchars($b['status']); ?>
                </span>
              </td>
              <td>
                <form method="POST" style="display:flex;gap:6px;">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
                  <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                  <select name="new_status" style="background:var(--bg-surface);color:#fff;border:1px solid var(--border);border-radius:4px;padding:4px 8px;font-size:11px;">
                    <?php foreach ($allowedStatuses as $status): $statusLabel = $status === 'Confirmed' ? 'Confirmed (Approved)' : $status; ?>
                      <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $b['status'] === $status ? 'selected' : ''; ?>><?php echo htmlspecialchars($statusLabel); ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="update_status" style="background:var(--accent);color:#000;border:none;border-radius:4px;padding:4px 8px;font-size:11px;font-weight:700;cursor:pointer;">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Services Management -->
  <div id="services" class="card" style="padding:24px;margin-top:32px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Services Management</h3>

    <?php if ($serviceLoadError): ?>
      <div role="alert" style="padding:12px 16px;margin-bottom:20px;border:1px solid var(--danger);border-radius:8px;color:var(--danger);background:rgba(239,68,68,0.15);">
        <?php echo htmlspecialchars($serviceLoadError); ?>
      </div>
    <?php endif; ?>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Duration</th>
            <th>Active</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($services)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No services have been added yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($services as $s): ?>
            <tr>
              <td>
                <strong style="color:var(--accent);"><?php echo htmlspecialchars($s['name']); ?></strong>
                <?php if (!empty($s['tagline'])): ?><div style="font-size:11px;color:var(--text-sub);margin-top:3px;"><?php echo htmlspecialchars($s['tagline']); ?></div><?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($s['category']); ?></td>
              <td><strong>GHS <?php echo number_format((float)$s['starting_price'], 2); ?></strong></td>
              <td><?php echo htmlspecialchars($s['duration_label'] ?: 'Not set'); ?></td>
              <td>
                <form method="POST" style="display:flex;align-items:center;gap:6px;">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
                  <input type="hidden" name="service_id" value="<?php echo (int)$s['id']; ?>">
                  <input type="hidden" name="toggle_service" value="1">
                  <input type="checkbox" name="is_active" value="1" onchange="this.form.submit()" <?php echo (int)$s['is_active'] === 1 ? 'checked' : ''; ?> style="cursor:pointer;" aria-label="Toggle <?php echo htmlspecialchars($s['name']); ?> availability">
                </form>
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="admin.php?edit_service=<?php echo (int)$s['id']; ?>#service-form" class="btn-secondary" style="padding:6px 10px;font-size:11px;">Edit</a>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
                    <input type="hidden" name="service_id" value="<?php echo (int)$s['id']; ?>">
                    <button type="submit" name="delete_service" value="1" style="background:var(--danger);color:#fff;border:none;border-radius:4px;padding:6px 10px;font-size:11px;font-weight:700;cursor:pointer;" onclick="return confirm('Delete this service? Existing bookings will remain unchanged.')">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div id="service-form" style="margin-top:24px;padding-top:24px;border-top:1px solid var(--border);">
      <h4 style="font-size:14px;font-weight:700;color:#fff;margin-bottom:12px;"><?php echo $editingService ? 'Edit Service' : 'Add Service'; ?></h4>
      <form method="POST" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
        <input type="hidden" name="service_id" value="<?php echo $editingService ? (int)$editingService['id'] : 0; ?>">

        <div class="form-group">
          <label class="form-label" for="service-name">Service Name</label>
          <input class="form-control" id="service-name" name="name" maxlength="120" required value="<?php echo htmlspecialchars($editingService['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="service-category">Category</label>
          <select class="form-control" id="service-category" name="category" required>
            <?php foreach ($serviceCategories as $category): ?>
              <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($editingService['category'] ?? '') === $category ? 'selected' : ''; ?>><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="service-tagline">Tagline</label>
          <input class="form-control" id="service-tagline" name="tagline" maxlength="255" value="<?php echo htmlspecialchars($editingService['tagline'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="service-description">Description</label>
          <textarea class="form-control" id="service-description" name="description" rows="3" required><?php echo htmlspecialchars($editingService['description'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label" for="service-price">Starting Price (GHS)</label>
          <input class="form-control" id="service-price" name="starting_price" type="number" step="0.01" min="0" required value="<?php echo $editingService ? htmlspecialchars(number_format((float)$editingService['starting_price'], 2, '.', '')) : ''; ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="service-duration">Duration Label</label>
          <input class="form-control" id="service-duration" name="duration_label" maxlength="50" value="<?php echo htmlspecialchars($editingService['duration_label'] ?? ''); ?>">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label class="form-label" for="service-image">Service Image (JPEG, PNG or WebP; max 8 MB)</label>
          <?php if (!empty($editingService['image_url'])): ?>
            <div style="margin-bottom:10px;"><img loading="lazy" src="<?php echo htmlspecialchars($editingService['image_url']); ?>" alt="Current service image" style="width:180px;height:110px;object-fit:cover;border-radius:8px;border:1px solid var(--border);"></div>
          <?php endif; ?>
          <input class="form-control" id="service-image" name="service_image" type="file" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
            <input type="checkbox" id="service-active" name="is_active" value="1" <?php echo !$editingService || (int)$editingService['is_active'] === 1 ? 'checked' : ''; ?>>
            This service is active
          </label>
        </div>
        <div style="display:flex;gap:8px;">
          <button class="btn-primary" type="submit" name="save_service" value="1"><?php echo $editingService ? 'Save Changes' : 'Add Service'; ?></button>
          <?php if ($editingService): ?>
            <a href="admin.php#services" class="btn-secondary">Cancel Editing</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Events Management -->
  <div id="events" class="card" style="padding:24px;margin-top:32px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Events Management</h3>

    <?php if ($eventLoadError): ?>
      <div role="alert" style="padding:12px 16px;margin-bottom:20px;border:1px solid var(--danger);border-radius:8px;color:var(--danger);background:rgba(239,68,68,0.15);">
        <?php echo htmlspecialchars($eventLoadError); ?>
      </div>
    <?php endif; ?>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Title</th>
            <th>Date</th>
            <th>Time</th>
            <th>Location</th>
            <th>Price</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($events)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">No events have been added yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($events as $e): ?>
            <tr>
              <td>
                <strong style="color:var(--accent);"><?php echo htmlspecialchars($e['title']); ?></strong>
                <?php if (!empty($e['summary'])): ?><div style="font-size:11px;color:var(--text-sub);margin-top:3px;"><?php echo htmlspecialchars($e['summary']); ?></div><?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($e['event_date'] ?: 'Not set'); ?></td>
              <td><?php echo htmlspecialchars($e['event_time'] ?: 'Not set'); ?></td>
              <td><?php echo htmlspecialchars($e['location']); ?></td>
              <td><strong>GHS <?php echo number_format((float)$e['price'], 2); ?></strong></td>
              <td>
                <span class="badge <?php echo $e['status'] === 'completed' ? 'badge-confirmed' : ($e['status'] === 'cancelled' ? 'badge-cancelled' : 'badge-pending'); ?>">
                  <?php echo htmlspecialchars($e['status']); ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:6px;">
                  <a href="admin.php?edit_event=<?php echo (int)$e['id']; ?>#event-form" class="btn-secondary" style="padding:6px 10px;font-size:11px;">Edit</a>
                  <?php if (($e['status'] ?? '') !== 'completed'): ?><form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>"><input type="hidden" name="event_id" value="<?php echo (int)$e['id']; ?>"><button type="submit" name="mark_event_completed" value="1" class="btn-secondary" style="padding:6px 10px;font-size:11px;">Mark Completed</button></form><?php endif; ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
                    <input type="hidden" name="event_id" value="<?php echo (int)$e['id']; ?>">
                    <button type="submit" name="delete_event" value="1" style="background:var(--danger);color:#fff;border:none;border-radius:4px;padding:6px 10px;font-size:11px;font-weight:700;cursor:pointer;" onclick="return confirm('Delete this event? All associated registrations will also be removed.')">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div id="event-form" class="card" style="padding:24px;margin-bottom:24px;">
      <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;"><?php echo $editingEvent ? 'Edit Event' : 'Add Event'; ?></h3>
      <form method="POST" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>"><input type="hidden" name="event_id" value="<?php echo $editingEvent ? (int)$editingEvent['id'] : 0; ?>">
        <div class="form-group"><label class="form-label">Event title</label><input class="form-control" name="title" maxlength="255" required value="<?php echo htmlspecialchars($editingEvent['title'] ?? ''); ?>"></div>
        <div class="form-group"><label class="form-label">Short summary</label><input class="form-control" name="summary" maxlength="255" value="<?php echo htmlspecialchars($editingEvent['summary'] ?? ''); ?>"></div>
        <div class="form-group"><label class="form-label">Event date</label><input class="form-control" name="event_start_date" type="date" required value="<?php echo htmlspecialchars(eventStartDate($editingEvent ?: [])); ?>"></div>
        <div class="form-group"><label class="form-label">Event time</label><input class="form-control" name="event_time" maxlength="80" value="<?php echo htmlspecialchars($editingEvent['event_time'] ?? ''); ?>" placeholder="10:00 AM - 4:00 PM"></div>
        <div class="form-group"><label class="form-label">Location</label><input class="form-control" name="location" maxlength="255" required value="<?php echo htmlspecialchars($editingEvent['location'] ?? ''); ?>"></div>
        <div class="form-group"><label class="form-label">Price (GHS)</label><input class="form-control" name="price" type="number" min="0" step="0.01" required value="<?php echo $editingEvent ? htmlspecialchars(number_format((float)$editingEvent['price'],2,'.','')) : '0'; ?>"></div>
        <div class="form-group"><label class="form-label">Capacity (0 = unlimited)</label><input class="form-control" name="capacity" type="number" min="0" step="1" required value="<?php echo (int)($editingEvent['capacity'] ?? 50); ?>"></div>
        <div class="form-group"><label class="form-label">Status</label><select class="form-control" name="status"><option value="upcoming" <?php echo ($editingEvent['status'] ?? 'upcoming') === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option><option value="ongoing" <?php echo ($editingEvent['status'] ?? '') === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option><option value="completed" <?php echo ($editingEvent['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo ($editingEvent['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option></select></div>
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($editingEvent['description'] ?? ''); ?></textarea></div>
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Banner image (JPEG, PNG or WebP; max 8 MB)</label><?php if (!empty($editingEvent['banner_image'])):?><div style="margin:8px 0;"><img loading="lazy" src="<?php echo htmlspecialchars($editingEvent['banner_image']); ?>" alt="Current banner" style="width:220px;height:120px;object-fit:cover;border-radius:8px;"></div><?php endif;?><input class="form-control" name="banner_image" type="file" accept="image/jpeg,image/png,image/webp"></div>
        <div style="grid-column:1/-1;display:flex;gap:8px;"><button class="btn-primary" type="submit" name="save_event" value="1"><?php echo $editingEvent ? 'Save Event' : 'Create Event'; ?></button><?php if ($editingEvent): ?><a class="btn-secondary" href="admin.php#events">Cancel</a><?php endif;?></div>
      </form>
    </div>

    <div style="margin:20px 0 24px;">
      <?php foreach ($events as $event): $registrations = $eventRegistrations[(int)$event['id']] ?? []; ?>
        <details class="card" style="padding:16px;margin-bottom:10px;"><summary style="cursor:pointer;font-weight:700;color:#fff;"><?php echo htmlspecialchars($event['title']); ?> — Registered Attendees (<?php echo count($registrations); ?>)</summary>
          <?php if (!$registrations): ?><p style="color:var(--text-muted);padding-top:12px;">No attendees registered.</p><?php else:?><div style="overflow-x:auto;margin-top:12px;"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Ticket</th></tr></thead><tbody><?php foreach($registrations as $registration):?><tr><td><?php echo htmlspecialchars($registration['attendee_name']);?></td><td><?php echo htmlspecialchars($registration['email'] ?? $registration['attendee_email']);?></td><td><?php echo htmlspecialchars($registration['attendee_phone']);?></td><td><?php echo htmlspecialchars($registration['ticket_code']);?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
        </details>
      <?php endforeach; ?>
    </div>

    <?php foreach ($events as $event): $eventStatus = eventComputedStatus($event); if ($eventStatus !== 'completed') continue; $linkedProject = null; foreach ($portfolioItems as $project) { if ((int)($project['event_id'] ?? 0) === (int)$event['id']) { $linkedProject = $project; break; } } ?>
      <div class="card" style="padding:24px;margin-bottom:24px;">
        <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:6px;">Publish Event to Portfolio: <?php echo htmlspecialchars($event['title']); ?></h3>
        <p class="section-desc" style="margin-bottom:16px;"><?php echo $linkedProject ? 'A linked portfolio project already exists. Submit again to update it.' : 'No linked portfolio project exists yet.'; ?></p>
        <form method="POST" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>"><input type="hidden" name="event_id" value="<?php echo (int)$event['id']; ?>">
          <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Portfolio description</label><textarea class="form-control" name="portfolio_description" rows="4"><?php echo htmlspecialchars($linkedProject['description'] ?? $event['description'] ?? ''); ?></textarea></div>
          <div class="form-group"><label class="form-label">Cover photograph<?php echo $linkedProject ? ' (optional replacement)' : ''; ?></label><input class="form-control" name="portfolio_cover" type="file" accept="image/jpeg,image/png,image/webp" <?php echo $linkedProject ? '' : 'required'; ?>></div>
          <div class="form-group"><label class="form-label">Additional photographs</label><input class="form-control" name="portfolio_gallery[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label class="form-label">Uploaded videos (MP4, WebM or MOV)</label><input class="form-control" name="portfolio_videos[]" type="file" accept="video/mp4,video/webm,video/quicktime" multiple></div>
          <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Video links (YouTube, Vimeo or direct URL; one per line)</label><textarea class="form-control" name="portfolio_video_links" rows="3"></textarea></div>
          <div style="grid-column:1/-1;"><button class="btn-primary" type="submit" name="publish_event_portfolio" value="1"><?php echo $linkedProject ? 'Update Event Portfolio Project' : 'Publish Event to Portfolio'; ?></button></div>
        </form>
      </div>
    <?php endforeach; ?>
  </div>

  <section id="portfolio" style="margin-top:40px;">
    <div style="margin-bottom:20px;">
      <span class="section-tag">Public Gallery</span>
      <h2 style="font-size:22px;font-weight:800;color:#fff;">Portfolio Management</h2>
      <p class="section-desc">Manage projects, galleries, videos, featured selections and publication.</p>
    </div>
    <?php if ($portfolioLoadError): ?><div role="alert" class="card" style="padding:14px;color:var(--danger);"><?php echo htmlspecialchars($portfolioLoadError); ?></div><?php endif; ?>
    <div class="card" style="padding:24px;margin-bottom:24px;">
      <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Add New Project</h3>
      <form method="POST" enctype="multipart/form-data" class="portfolio-admin-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>">
        <div class="form-group"><label class="form-label">Project title</label><input class="form-control" name="title" maxlength="200" required></div>
        <div class="form-group"><label class="form-label">Category</label><select class="form-control" name="category" required><?php foreach ($portfolioCategories as $category): ?><option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category === 'Video Podcasting' ? 'Podcast' : ($category === 'Events' ? 'Event' : $category)); ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="form-label">Client</label><input class="form-control" name="client_name" maxlength="150"></div>
        <div class="form-group"><label class="form-label">Location</label><input class="form-control" name="location" maxlength="150"></div>
        <div class="form-group"><label class="form-label">Cover image (JPEG, PNG, WebP; max 8 MB)</label><input class="form-control" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" required></div>
        <div class="form-group"><label class="form-label">Additional gallery images (multiple allowed, max 8 MB each)</label><input class="form-control" name="gallery_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></div>
        <div class="form-group"><label class="form-label">Upload videos (MP4, WebM or MOV; max 50 MB each)</label><input class="form-control" name="video_files[]" type="file" accept="video/mp4,video/webm,video/quicktime" multiple></div>
        <div class="form-group"><label class="form-label">Video links (YouTube/Vimeo/direct URL; one per line)</label><textarea class="form-control" name="video_links" rows="3" placeholder="https://www.youtube.com/watch?v=..."></textarea></div>
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Project description</label><textarea class="form-control" name="description" rows="4"></textarea></div>
        <div class="form-group"><label class="form-label">Publication</label><select class="form-control" name="status"><option value="draft">Save as draft</option><option value="published">Publish now</option></select></div>
        <div class="form-group" style="display:flex;align-items:center;padding-top:28px;"><label style="display:flex;align-items:center;gap:9px;color:#fff;"><input type="checkbox" name="is_featured" value="1"> Feature this project</label></div>
        <div style="grid-column:1/-1;"><button class="btn-primary" type="submit" name="save_portfolio" value="1">Add Project</button></div>
      </form>
    </div>
    <div class="portfolio-admin-list">
      <?php if (!$portfolioItems && !$portfolioLoadError): ?>
        <p style="color:var(--text-muted);">No portfolio projects yet.</p><?php endif; ?>
      <?php foreach ($portfolioItems as $item): $itemMedia = $mediaByProject[(int)$item['id']] ?? []; ?>
        <article class="card portfolio-admin-card">
          <img loading="lazy" src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="portfolio-admin-cover">
          <form method="POST" enctype="multipart/form-data" class="portfolio-admin-edit">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>"><input type="hidden" name="portfolio_id" value="<?php echo (int)$item['id']; ?>">
            <div class="form-group"><label class="form-label">Title</label><input class="form-control" name="title" maxlength="200" required value="<?php echo htmlspecialchars($item['title']); ?>"></div>
            <div class="form-group"><label class="form-label">Category</label><select class="form-control" name="category"><?php foreach ($portfolioCategories as $category): ?><option value="<?php echo htmlspecialchars($category); ?>" <?php echo $item['category']===$category?'selected':''; ?>><?php echo htmlspecialchars($category === 'Video Podcasting' ? 'Podcast' : ($category === 'Events' ? 'Event' : $category)); ?></option><?php endforeach; ?></select></div>
            <div class="portfolio-admin-two"><div class="form-group"><label class="form-label">Client</label><input class="form-control" name="client_name" maxlength="150" value="<?php echo htmlspecialchars($item['client_name'] ?? ''); ?>"></div><div class="form-group"><label class="form-label">Location</label><input class="form-control" name="location" maxlength="150" value="<?php echo htmlspecialchars($item['location'] ?? ''); ?>"></div></div>
            <div class="form-group"><label class="form-label">Replace cover image (optional)</label><input class="form-control" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp"></div>
            <div class="form-group"><label class="form-label">Add gallery images</label><input class="form-control" name="gallery_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></div>
            <div class="form-group"><label class="form-label">Add video files (MP4, WebM, MOV; max 50 MB each)</label><input class="form-control" name="video_files[]" type="file" accept="video/mp4,video/webm,video/quicktime" multiple></div>
            <div class="form-group"><label class="form-label">Add video links (one per line)</label><textarea class="form-control" name="video_links" rows="2" placeholder="https://..."></textarea></div>
            <?php if ($itemMedia): ?><div class="portfolio-media-manage"><strong>Current project media</strong><?php foreach ($itemMedia as $media): ?><label class="portfolio-media-row"><span><?php echo $media['media_type']==='video'?'Video':'Image'; ?>: <?php echo htmlspecialchars(basename(parse_url($media['media_url'],PHP_URL_PATH) ?: $media['media_url'])); ?></span><span><input type="checkbox" name="remove_media[]" value="<?php echo (int)$media['id']; ?>"> Remove</span></label><?php endforeach; ?></div><?php endif; ?>
            <div class="portfolio-admin-two"><div class="form-group"><label class="form-label">Publication status</label><select class="form-control" name="status"><option value="draft" <?php echo ($item['status']??'published')==='draft'?'selected':''; ?>>Draft</option><option value="published" <?php echo ($item['status']??'published')==='published'?'selected':''; ?>>Published</option></select></div><div class="form-group" style="display:flex;align-items:center;padding-top:25px;"><label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="is_featured" value="1" <?php echo (int)($item['is_featured'] ?? 0) === 1 ? 'checked' : ''; ?>> Featured project</label></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
              <button class="btn-primary" type="submit" name="save_portfolio" value="1">Save Project</button>
              <button type="submit" name="delete_portfolio" value="1" style="background:var(--danger);color:#fff;border:none;border-radius:6px;padding:10px 14px;font-weight:700;cursor:pointer;" onclick="return confirm('Delete this portfolio project and all of its uploaded media?')">Delete Project</button>
            </div>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<script>
(function(){
  const bell=document.getElementById('booking-bell');
  const panel=document.getElementById('booking-notification-panel');
  const countEl=document.getElementById('booking-unread-count');
  const listEl=document.getElementById('booking-notification-list');
  if(!bell||!panel||!countEl||!listEl)return;

  function escapeHtml(value){const div=document.createElement('div');div.textContent=String(value||'');return div.innerHTML;}

  async function refreshNotifications(){
    try{
      const response=await fetch('booking_notifications.php',{credentials:'same-origin',cache:'no-store'});
      if(!response.ok)return;
      const data=await response.json();
      const unread=parseInt(data.unread||0,10);
      countEl.textContent=unread;
      countEl.style.display=unread>0?'block':'none';
      listEl.innerHTML='';
      (data.recent||[]).forEach(booking=>{
        const item=document.createElement('div');
        const unreadItem=!booking.admin_seen_at;
        item.style='padding:10px;border-radius:8px;background:'+(unreadItem?'rgba(250,204,21,.08)':'var(--bg-surface)')+';border:1px solid '+(unreadItem?'#facc15':'var(--border)')+';';
        item.innerHTML='<div style="font-weight:700;color:#fff;">'+escapeHtml(booking.client_name)+' — '+escapeHtml(booking.service_name)+'</div><div style="font-size:11px;color:var(--text-sub);margin-top:3px;">'+escapeHtml(booking.booking_ref)+' • '+escapeHtml(booking.booking_date)+' • GHS '+parseFloat(booking.total_amount).toFixed(2)+'</div>'; 
        listEl.appendChild(item);
      });
    }catch(error){}
  }

  bell.addEventListener('click',()=>{const open=panel.style.display==='block';panel.style.display=open?'none':'block';bell.setAttribute('aria-expanded',open?'false':'true');if(!open)refreshNotifications();});
  document.getElementById('mark-bookings-read').addEventListener('click',async()=>{
    const form=new URLSearchParams();
    form.set('csrf_token','<?php echo htmlspecialchars($_SESSION['admin_status_csrf']); ?>');
    await fetch('booking_notifications.php?action=mark_seen',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:form.toString()});
    countEl.textContent='0';countEl.style.display='none';refreshNotifications();
  });
  document.addEventListener('click',event=>{if(!bell.contains(event.target)&&!panel.contains(event.target))panel.style.display='none';});
  refreshNotifications();
  setInterval(refreshNotifications,15000);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>