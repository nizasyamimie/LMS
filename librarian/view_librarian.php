<?php include ('../header.php'); ?>

        <div class="page-title">
            <div class="title_left">
                <h3>
					<small>Home / Librarian Profile</small> / View Individual
                </h3>
            </div>
        </div>
        <div class="clearfix"></div>
 
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-info"></i> Individual Information</h2>
                        <ul class="nav navbar-right panel_toolbox">
                            <li>
							<a href="librarian.php" style="background:none;">
							<button class="btn btn-primary"><i class="fa fa-arrow-left"></i> Back</button>
							</a>
							</li>
                        </ul>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <!-- content starts here -->

						<div class="table-responsive">
							<table cellpadding="0" cellspacing="0" border="0" class="table table-striped table-bordered">
								
							<thead>
								<tr>
									<th>First Name</th>
									<th>Last Name</th>
									<th>Email</th>
									<th>Phone</th>
									<th>Role</th>
								</tr>
							</thead>
							<tbody>
<?php
		if (isset($_GET['user_id'])) {
            $id = (int) $_GET['user_id'];
            $result1 = mysqli_query($con,"SELECT * FROM users WHERE user_id='$id'");
            while($row = mysqli_fetch_array($result1)){
                $profile_image = '';
                if (isset($row['profile_image']) && !empty($row['profile_image'])) {
                    $profile_image = $row['profile_image'];
                } elseif (isset($row['admin_image']) && !empty($row['admin_image'])) {
                    $profile_image = $row['admin_image'];
                }
		?>
							<tr>
								<td><?php echo $row['firstname']; ?></td> 
								<td><?php echo $row['lastname']; ?></td> 
								<td><?php echo $row['email']; ?></td> 
								<td><?php echo $row['phone']; ?></td> 
								<td><?php echo ucfirst($row['role']); ?></td> 
							</tr>
							<?php }
        } ?>
							</tbody>
							</table>
						</div>
						
                        <!-- content ends here -->
                    </div>
                </div>
            </div>
        </div>

<?php include ('../footer.php'); ?>
