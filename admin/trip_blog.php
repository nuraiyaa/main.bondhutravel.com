<?php
session_start();
include '../config/config.php';

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Stats
$total    = $mysqli->query("SELECT COUNT(*) as t FROM blogs")->fetch_assoc()['t'] ?? 0;
$active   = $mysqli->query("SELECT COUNT(*) as t FROM blogs WHERE status='active'")->fetch_assoc()['t'] ?? 0;
$inactive = $mysqli->query("SELECT COUNT(*) as t FROM blogs WHERE status='inactive'")->fetch_assoc()['t'] ?? 0;

// Search / filter
$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? '';
$where  = "WHERE 1";
if($search)  $where .= " AND (title LIKE '%".  $mysqli->real_escape_string($search)."%' OR author LIKE '%".$mysqli->real_escape_string($search)."%')";
if($filter)  $where .= " AND status='".$mysqli->real_escape_string($filter)."'";

$result = $mysqli->query("SELECT * FROM blogs $where ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trip Blogs — Admin Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
    --primary:#2563eb;--primary-hover:#1d4ed8;--primary-light:rgba(37,99,235,.09);
    --success:#10b981;--warning:#f59e0b;--danger:#ef4444;
    --dark:#0f172a;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;
    --slate-300:#cbd5e1;--slate-600:#475569;--slate-700:#334155;--slate-800:#1e293b;
    --shadow-sm:0 1px 3px rgba(0,0,0,.06);
    --shadow-md:0 4px 16px rgba(0,0,0,.08);
    --shadow-lg:0 12px 32px rgba(0,0,0,.1);
    --r-sm:8px;--r-md:14px;--r-lg:18px;--r-xl:26px;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#f4f7fa;color:var(--slate-800);overflow-x:hidden;}

/* LAYOUT */
.content{margin-left:260px;padding:32px 36px;min-height:100vh;transition:all .4s;}
@media(max-width:991px){.content{margin-left:0;padding:20px 15px;}}

/* PAGE HEADER */
.page-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;margin-bottom:28px;}
.page-title h2{margin:0 0 4px;font-size:26px;font-weight:800;color:var(--dark);}
.page-title p{margin:0;font-size:14px;color:var(--slate-600);}

/* STATS */
.stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;margin-bottom:28px;}
.stat-card{background:#fff;border-radius:var(--r-lg);padding:20px 22px;box-shadow:var(--shadow-sm);border:1px solid var(--slate-200);display:flex;align-items:center;justify-content:space-between;transition:transform .25s,box-shadow .25s;}
.stat-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-md);}
.stat-info h4{font-size:12.5px;font-weight:600;color:var(--slate-600);margin:0 0 6px;}
.stat-info h3{font-size:28px;font-weight:800;margin:0;color:var(--dark);}
.stat-icon{width:50px;height:50px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:20px;}
.stat-icon.blue{background:rgba(37,99,235,.1);color:var(--primary);}
.stat-icon.green{background:rgba(16,185,129,.1);color:var(--success);}
.stat-icon.amber{background:rgba(245,158,11,.1);color:var(--warning);}

/* TOOLBAR */
.toolbar{background:#fff;border-radius:var(--r-lg);padding:18px 22px;box-shadow:var(--shadow-sm);border:1px solid var(--slate-200);margin-bottom:22px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
.search-wrap{flex:1;min-width:200px;display:flex;align-items:center;gap:10px;background:var(--slate-50);border:1px solid var(--slate-200);border-radius:var(--r-md);padding:10px 14px;transition:.2s;}
.search-wrap:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px rgba(37,99,235,.12);}
.search-wrap i{color:#94a3b8;font-size:13px;}
.search-wrap input{border:none;outline:none;background:transparent;font-family:inherit;font-size:14px;color:var(--slate-800);width:100%;}
.filter-tabs{display:flex;gap:6px;}
.filter-tab{padding:9px 16px;border-radius:var(--r-md);border:1px solid var(--slate-200);background:var(--slate-50);color:var(--slate-600);font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:.2s;white-space:nowrap;}
.filter-tab:hover{background:var(--slate-100);}
.filter-tab.active{background:var(--primary);color:#fff;border-color:var(--primary);}

/* BUTTON */
.btn{padding:11px 20px;border-radius:var(--r-md);border:none;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:.2s;text-decoration:none;}
.btn-primary{background:linear-gradient(135deg,var(--primary),#1d4ed8);color:#fff;box-shadow:0 4px 14px rgba(37,99,235,.3);}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(37,99,235,.35);}
.btn-danger{background:var(--danger);color:#fff;}
.btn-danger:hover{background:#dc2626;}
.btn-secondary{background:var(--slate-100);color:var(--slate-700);border:1px solid var(--slate-200);}
.btn-secondary:hover{background:var(--slate-200);}

/* BLOG CARDS GRID */
.blog-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:22px;}
.blog-card{background:#fff;border-radius:var(--r-xl);overflow:hidden;box-shadow:var(--shadow-sm);border:1px solid var(--slate-200);transition:transform .25s,box-shadow .25s;display:flex;flex-direction:column;}
.blog-card:hover{transform:translateY(-5px);box-shadow:var(--shadow-lg);}
.blog-card-img{position:relative;height:185px;overflow:hidden;}
.blog-card-img img{width:100%;height:100%;object-fit:cover;transition:transform .4s ease;}
.blog-card:hover .blog-card-img img{transform:scale(1.06);}
.blog-card-img .status-badge{position:absolute;top:12px;right:12px;padding:5px 13px;border-radius:20px;font-size:11px;font-weight:800;text-transform:uppercase;}
.status-badge.active{background:rgba(16,185,129,.92);color:#fff;}
.status-badge.inactive{background:rgba(239,68,68,.88);color:#fff;}
.blog-card-body{padding:18px 20px;flex:1;display:flex;flex-direction:column;gap:10px;}
.blog-card-body h3{font-size:16px;font-weight:700;color:var(--dark);line-height:1.4;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.blog-meta{display:flex;align-items:center;gap:14px;font-size:12.5px;color:var(--slate-600);}
.blog-meta span{display:flex;align-items:center;gap:5px;}
.blog-excerpt{font-size:13.5px;color:var(--slate-600);line-height:1.65;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;flex:1;}
.blog-card-footer{padding:14px 20px;border-top:1px solid var(--slate-100);display:flex;gap:8px;align-items:center;background:var(--slate-50);}
.act-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 14px;border-radius:var(--r-sm);font-size:12.5px;font-weight:700;cursor:pointer;border:none;transition:.2s;font-family:inherit;}
.act-edit{background:rgba(37,99,235,.1);color:var(--primary);}
.act-edit:hover{background:rgba(37,99,235,.2);}
.act-del{background:rgba(239,68,68,.1);color:var(--danger);}
.act-del:hover{background:rgba(239,68,68,.2);}
.act-view{background:rgba(16,185,129,.1);color:var(--success);text-decoration:none;}
.act-view:hover{background:rgba(16,185,129,.2);}

/* EMPTY STATE */
.empty-state{text-align:center;padding:70px 20px;background:#fff;border-radius:var(--r-xl);border:2px dashed var(--slate-200);}
.empty-state i{font-size:52px;color:var(--slate-300);margin-bottom:18px;}
.empty-state h3{font-size:20px;font-weight:700;color:var(--slate-700);margin:0 0 8px;}
.empty-state p{color:var(--slate-600);font-size:14px;}

/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(8px);display:none;align-items:center;justify-content:center;padding:20px;z-index:9999;overflow-y:auto;}
.modal-card{background:#fff;width:100%;max-width:660px;border-radius:var(--r-xl);overflow:hidden;animation:popUp .28s ease;border:1px solid var(--slate-200);}
@keyframes popUp{from{opacity:0;transform:scale(.92) translateY(20px);}to{opacity:1;transform:scale(1) translateY(0);}}
.modal-head{background:var(--dark);padding:20px 26px;display:flex;justify-content:space-between;align-items:center;}
.modal-head h3{margin:0;font-size:18px;font-weight:700;color:#fff;}
.modal-close{background:rgba(255,255,255,.12);border:none;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:14px;transition:.2s;}
.modal-close:hover{background:rgba(255,255,255,.25);}
.modal-body{padding:26px;max-height:82vh;overflow-y:auto;}
.form-group{margin-bottom:18px;}
.form-group label{display:block;margin-bottom:7px;font-size:13px;font-weight:700;color:var(--slate-700);}
.form-control{width:100%;border:1px solid var(--slate-200);background:var(--slate-50);border-radius:var(--r-md);padding:12px 14px;outline:none;font-size:14px;font-family:inherit;color:var(--slate-800);transition:.2s;}
.form-control:focus{border-color:var(--primary);background:#fff;box-shadow:0 0 0 3px rgba(37,99,235,.12);}
textarea.form-control{min-height:150px;resize:vertical;}

/* TOAST */
.toast-msg{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(100px);background:var(--dark);color:#fff;padding:14px 28px;border-radius:40px;font-size:14px;font-weight:600;z-index:99999;transition:.4s;opacity:0;box-shadow:var(--shadow-lg);}
.toast-msg.show{transform:translateX(-50%) translateY(0);opacity:1;}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="content">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="page-title">
            <h2>✍️ Trip Blogs</h2>
            <p>Manage and publish travel stories for your audience</p>
        </div>
        <button class="btn btn-primary" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Add New Blog
        </button>
    </div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-info">
                <h4>Total Blogs</h4>
                <h3><?php echo $total; ?></h3>
            </div>
            <div class="stat-icon blue"><i class="fas fa-blog"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h4>Active Blogs</h4>
                <h3><?php echo $active; ?></h3>
            </div>
            <div class="stat-icon green"><i class="fas fa-eye"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h4>Inactive / Draft</h4>
                <h3><?php echo $inactive; ?></h3>
            </div>
            <div class="stat-icon amber"><i class="fas fa-eye-slash"></i></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search by title or author..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="filter-tabs">
            <a href="trip_blog.php" class="filter-tab <?php echo (!$filter)?'active':''; ?>">All</a>
            <a href="trip_blog.php?status=active" class="filter-tab <?php echo ($filter=='active')?'active':''; ?>">Active</a>
            <a href="trip_blog.php?status=inactive" class="filter-tab <?php echo ($filter=='inactive')?'active':''; ?>">Inactive</a>
        </div>
    </div>

    <!-- BLOG GRID -->
    <?php if($result && $result->num_rows > 0): ?>
    <div class="blog-grid" id="blogGrid">
        <?php while($row = $result->fetch_assoc()): ?>
        <div class="blog-card">
            <div class="blog-card-img">
                <img src="../assets/images/blog/<?php echo htmlspecialchars($row['image']); ?>"
                     onerror="this.src='../assets/images/default.jpg'" alt="<?php echo htmlspecialchars($row['title']); ?>">
                <span class="status-badge <?php echo $row['status']; ?>">
                    <?php echo ucfirst($row['status']); ?>
                </span>
            </div>
            <div class="blog-card-body">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <div class="blog-meta">
                    <span><i class="fas fa-user-edit"></i><?php echo htmlspecialchars($row['author']); ?></span>
                    <span><i class="far fa-calendar-alt"></i><?php echo date("d M Y", strtotime($row['created_at'])); ?></span>
                </div>
                <p class="blog-excerpt"><?php echo htmlspecialchars(substr(strip_tags($row['content']), 0, 160)); ?>...</p>
            </div>
            <div class="blog-card-footer">
                <button class="act-btn act-edit" onclick="openEditModal(
                    <?php echo $row['id']; ?>,
                    `<?php echo addslashes(htmlspecialchars($row['title'])); ?>`,
                    `<?php echo addslashes(htmlspecialchars($row['author'])); ?>`,
                    `<?php echo addslashes(htmlspecialchars($row['content'])); ?>`,
                    `<?php echo $row['status']; ?>`
                )">
                    <i class="fas fa-pen"></i> Edit
                </button>
                <a href="../blog-details.php?id=<?php echo $row['id']; ?>" target="_blank" class="act-btn act-view">
                    <i class="fas fa-external-link-alt"></i> View
                </a>
                <button class="act-btn act-del" onclick="deleteBlog(<?php echo $row['id']; ?>, '<?php echo addslashes(htmlspecialchars($row['title'])); ?>')">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-blog"></i>
        <h3>No blogs found</h3>
        <p>Click "Add New Blog" to publish your first travel story.</p>
    </div>
    <?php endif; ?>

</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3><i class="fas fa-plus-circle"></i> Add New Blog</h3>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" action="blog_add.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Blog Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="Enter an engaging title..." required>
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" class="form-control" placeholder="Author name">
                </div>
                <div class="form-group">
                    <label>Cover Image *</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" class="form-control" placeholder="Write your travel story here..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;justify-content:center;">
                    <i class="fas fa-paper-plane"></i> Publish Blog
                </button>
            </form>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3><i class="fas fa-pen"></i> Edit Blog</h3>
            <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" action="blog_update.php" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Blog Title *</label>
                    <input type="text" name="title" id="edit_title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" id="edit_author" class="form-control">
                </div>
                <div class="form-group">
                    <label>Change Cover Image <small style="color:var(--slate-600);font-weight:400;">(leave blank to keep current)</small></label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" id="edit_content" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;justify-content:center;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<!-- DELETE CONFIRM MODAL -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-card" style="max-width:420px;">
        <div class="modal-head" style="background:#ef4444;">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <button class="modal-close" onclick="closeModal('deleteModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" style="text-align:center;">
            <i class="fas fa-trash" style="font-size:46px;color:#ef4444;margin-bottom:16px;display:block;"></i>
            <p style="font-size:16px;font-weight:600;color:var(--dark);margin:0 0 8px;">Delete this blog post?</p>
            <p id="deleteTitle" style="font-size:14px;color:var(--slate-600);margin:0 0 24px;"></p>
            <div style="display:flex;gap:12px;justify-content:center;">
                <button class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <a id="deleteConfirmLink" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Yes, Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="toast-msg" id="toastMsg"></div>

<script>
// Live search in grid
document.getElementById('searchInput').addEventListener('input', function(){
    const val = this.value.toLowerCase();
    document.querySelectorAll('.blog-card').forEach(card => {
        const text = card.innerText.toLowerCase();
        card.style.display = text.includes(val) ? '' : 'none';
    });
});

function openAddModal(){
    document.getElementById('addModal').style.display = 'flex';
}

function openEditModal(id, title, author, content, status){
    document.getElementById('edit_id').value    = id;
    document.getElementById('edit_title').value = title;
    document.getElementById('edit_author').value = author;
    document.getElementById('edit_content').value = content;
    document.getElementById('edit_status').value = status;
    document.getElementById('editModal').style.display = 'flex';
}

function closeModal(id){
    document.getElementById(id).style.display = 'none';
}

function deleteBlog(id, title){
    document.getElementById('deleteTitle').textContent = '"' + title + '"';
    document.getElementById('deleteConfirmLink').href = 'blog_delete.php?id=' + id;
    document.getElementById('deleteModal').style.display = 'flex';
}

// Close on outside click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e){
        if(e.target === overlay) overlay.style.display = 'none';
    });
});

// Show toast if success param in URL
const params = new URLSearchParams(window.location.search);
if(params.get('added') || params.get('updated') || params.get('deleted')){
    let msg = params.get('added') ? '✅ Blog published successfully!' :
              params.get('updated') ? '✅ Blog updated successfully!' :
              '🗑️ Blog deleted successfully!';
    const t = document.getElementById('toastMsg');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}
</script>
</body>
</html>