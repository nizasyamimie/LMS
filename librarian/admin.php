<?php include ('../header.php');
?>

        <div class="page-title">
            <div class="title_left">
                <h3>
					<small>Home /</small>Librarian Accounts
                </h3>
            </div>
        </div>
        <div class="clearfix"></div>
 
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-info"></i>Librarian Information</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <!-- content starts here -->

						<div class="table-responsive">
							<table cellpadding="0" cellspacing="0" border="0" class="table table-striped table-bordered" id="example">
								
							<thead>
								<tr>
									<th>Image</th>
									<th>Full Name</th>
									<th>Role</th>
									<th>Email</th>
									<th>Action</th>
								</tr>
							</thead>
							<tbody>
							
							<?php
							$result= mysqli_query($con,"SELECT * FROM users WHERE role = 'librarian' ORDER BY user_id ASC") or die (mysqli_error($con));
							while ($row= mysqli_fetch_array ($result) ){
							$id=$row['user_id'];
                            $full_name = trim($row['firstname'].' '.(isset($row['middlename']) ? $row['middlename'].' ' : '').$row['lastname']);
                            $profile_image = '';
                            if (isset($row['profile_image']) && !empty($row['profile_image'])) {
                                $profile_image = $row['profile_image'];
                            } elseif (isset($row['admin_image']) && !empty($row['admin_image'])) {
                                $profile_image = $row['admin_image'];
                            }
							?>
							<tr>
								<td>
									<?php if($profile_image !== ''): ?>
									<img src="upload/<?php echo htmlspecialchars($profile_image); ?>" width="100px" height="100px" style="border:4px groove #CCCCCC; border-radius:5px;">
									<?php else: ?>
									<img src="images/user.png" width="100px" height="100px" style="border:4px groove #CCCCCC; border-radius:5px;">
									<?php endif; ?>	
								</td> 
								<td><?php echo htmlspecialchars($full_name); ?></td>
								<td><?php echo htmlspecialchars(ucfirst($row['role'])); ?></td>
								<td><?php echo htmlspecialchars($row['email']); ?></td>
								<td>
									<a class="btn btn-primary" for="ViewAdmin" href="view_admin.php<?php echo '?user_id='.$id; ?>">
										<i class="fa fa-search"></i>
									</a>
									<?php if ($_SESSION['user_id'] != $id) { ?>

									<a class="btn btn-danger" for="DeleteAdmin" href="#delete<?php echo $id;?>" data-toggle="modal" data-target="#delete<?php echo $id;?>">
										<i class="glyphicon glyphicon-trash icon-white"></i>
									</a> <?php } ?>
			
									<!-- delete modal admin -->
									<div class="modal fade" id="delete<?php  echo $id;?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
									<div class="modal-dialog">
										<div class="modal-content">
										<div class="modal-header">
											<h4 class="modal-title" id="myModalLabel"><i class="glyphicon glyphicon-user"></i> Librarian</h4>
										</div>
										<div class="modal-body">
												<div class="alert alert-danger">
													Are you sure you want to delete this librarian account?
												</div>
												<div class="modal-footer">
												<button class="btn btn-inverse" data-dismiss="modal" aria-hidden="true"><i class="glyphicon glyphicon-remove icon-white"></i> No</button>
												<a href="delete_admin.php<?php echo '?user_id='.$id; ?>" style="margin-bottom:5px;" class="btn btn-primary"><i class="glyphicon glyphicon-ok icon-white"></i> Yes</a>
												</div>
										</div>
										</div>
									</div>
									</div>
								</td> 
							</tr>
							<?php } ?>
							</tbody>
							</table>
						</div>
						
                        <!-- content ends here -->
                    </div>
                </div>
            </div>
        </div>

<?php include ('footer.php'); ?>
