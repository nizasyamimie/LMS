<?php include ('../header.php');
?>

        <div class="page-title">
            <div class="title_left">
                <h3>
					<small>Home /</small> Members
                </h3>
            </div>
        </div>
        <div class="clearfix"></div>
 
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-info"></i> Librarian Information</h2>
                        
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <!-- content starts here -->

						<div class="table-responsive">
							<table cellpadding="0" cellspacing="0" border="0" class="table table-striped table-bordered" id="example">
								
							<thead>
								<tr>
									<th>Full Name</th>
									<th>Email</th>
									<th>Action</th>
								</tr>
							</thead>
							<tbody>
							
							<?php
							$result= mysqli_query($con,"SELECT * FROM users WHERE role = 'borrower' ORDER BY user_id ASC") or die (mysqli_error($con));
							while ($row= mysqli_fetch_array ($result) ){
							$id=$row['user_id'];
                            $full_name = trim($row['firstname'].' '.(isset($row['middlename']) ? $row['middlename'].' ' : '').$row['lastname']);
                            $profile_image = '';
							?>
							<tr>
								<td><?php echo htmlspecialchars($full_name); ?></td>
								<td><?php echo htmlspecialchars($row['email']); ?></td>
								<td>
									<a class="btn btn-primary" for="ViewAdmin" href="view_member.php<?php echo '?user_id='.$id; ?>">
										<i class="fa fa-search"></i>
									</a>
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

<?php include ('../footer.php'); ?>
<?php include ('../header.php'); ?>

        <div class="page-title">
            <div class="title_left">
                <h3>
					<small>Home/ </small>Members
                </h3>
            </div>
        </div>
        <div class="clearfix"></div>
 
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                    <div class="row">
                             <a href="member_print.php" target="_blank" style="background:none;">
                            <button class="btn btn-danger pull-right"><i class="fa fa-print"></i> Print All Members List</button>
                            </a>
                      
                    
                        
							<a href="add_member.php" style="background:none;">
							<button class="btn btn-primary btn-outline pull-right"><i class="fa fa-plus"></i> Add Member</button>
							</a>
						
                            
                       
                        
                    </div>
                    <div class="x_content">
                        <!-- content starts here -->
								<form method="post" action="member_search.php">
                        			<div class="col-md-3">
                                        <select name="roll_number" class="select2_single form-control" required="required" tabindex="-1" >
										<option value="0">Search Member</option>
										<?php
										$result= mysqli_query($con,"select * from user") or die (mysqli_error($con));
										while ($row= mysqli_fetch_array ($result) ){
										$id=$row['user_id'];
										?>
                                            <option value="<?php echo $row['roll_number']; ?>"><?php echo $row['roll_number']; ?> - <?php echo $row['firstname']; ?></option>
										<?php } ?>
                                        </select>  
                                    </div>
                                    <button name="submit" type="submit" class="btn btn-primary"><i class="glyphicon glyphicon-log-in"></i> Submit</button>
						</form>

						
                        <!-- content ends here -->
                    </div>
                </div>
            </div>
        </div>

<?php include ('footer.php'); ?>