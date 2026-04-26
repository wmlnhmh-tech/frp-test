<?php
namespace SakuraPanel;

use SakuraPanel;

class PostHandler {
	
	public function switcher($params)
	{
		global $_config;
		
		if(isset($params['action']) && preg_match("/^[A-Za-z0-9\_\-]{1,20}$/", $params['action'])) {
			switch($params['action']) {
				case "login":
					$um = new SakuraPanel\UserManager();
					$pages = new SakuraPanel\Pages();
					if($_config['recaptcha']['enable']) {
						if(!isset($_POST["g-recaptcha-response"]) || !Utils::reCAPTCHA($_POST["g-recaptcha-response"])) {
							$data = Array("status" => false, "message" => "reCAPTCHA 验证失败，请刷新重试");
							$pages->loadPage("login", $data);
							exit;
						}
					}
					$data = $um->doLogin($_POST);
					if(isset($data['status']) && $data['status'] === true) {
						$_SESSION['user'] = $data['username'];
						$_SESSION['mail'] = $data['email'];
						$_SESSION['token'] = md5(mt_rand(0, 999999) . time() . $data['username']);
						exit("<script>location='?page=panel';</script>");
					}
					$pages->loadPage("login", $data);
					break;
				case "register":
					$um = new SakuraPanel\UserManager();
					$pages = new SakuraPanel\Pages();
					if($_config['recaptcha']['enable']) {
						if(!isset($_POST["g-recaptcha-response"]) || !Utils::reCAPTCHA($_POST["g-recaptcha-response"])) {
							$data = Array("status" => false, "message" => "reCAPTCHA 验证失败，请刷新重试");
							$pages->loadPage("register", $data);
							exit;
						}
					}
					$data = $um->doRegister($_POST);
					$pages->loadPage("register", $data);
					break;
				case "sendmail":
					$um = new SakuraPanel\UserManager();
					if(!$_config['smtp']['enable']) {
						exit("本站未开启 SMTP 服务！");
					}
					if(isset($_SESSION['reg_wait'])) {
						if(time() - $_SESSION['reg_wait'] < 60) {
							exit("您的操作过于频繁，请稍后再试。");
						}
					}
					if(!isset($_POST['mail']) || $_POST['mail'] == "") {
						exit("请填写邮箱！");
					}
					if(!$um->checkEmail($_POST['mail'])) {
						exit("不正确的邮箱格式！");
					}
					$rand = mt_rand(100000, 999999);
					$_SESSION['reg_verifycode'] = $rand;
					$_SESSION['reg_wait'] = time();
					$_SESSION['reg_email'] = $_POST['mail'];
					
					$um->sendRegisterEmail($_POST['mail'], $rand);
					exit("系统已发送一封邮件至您的邮箱，请查收。");
					break;
				case "findpass":
					$um = new SakuraPanel\UserManager();
					$pages = new SakuraPanel\Pages();
					if($_config['recaptcha']['enable']) {
						if(!isset($_POST["g-recaptcha-response"]) || !Utils::reCAPTCHA($_POST["g-recaptcha-response"])) {
							$data = Array("status" => false, "message" => "reCAPTCHA 验证失败，请刷新重试");
							$pages->loadPage("findpass", $data);
							exit;
						}
					}
					$data = $um->doFindpass($_POST);
					$pages->loadPage("findpass", $data);
					break;
				case "updatepass":
				    $um = new SakuraPanel\UserManager();
				    if ($um->isLogged()) {
				        SakuraPanel\Utils::checkCsrf();
				        // 检查表单数据
                        if(!isset($_POST['oldpass']) || !isset($_POST['newpass']) || !isset($_POST['newpass1'])) {
                            exit("<script>alert('请填写完整信息');history.go(-1);</script>");
                        }
                        
                        $oldpass = $_POST['oldpass'];
                        $newpass = $_POST['newpass'];
                        $newpass1 = $_POST['newpass1'];
                        
                        // 新密码 不能为空,且长度不能小于6
						if($newpass == "" || strlen($newpass) < 6) {
                            exit("<script>alert('新密码不能为空且长度不能小于6');history.go(-1);</script>");
                        }
                        
                        // 验证新密码一致性
                        if($newpass !== $newpass1) {
                            exit("<script>alert('两次输入的新密码不一致');history.go(-1);</script>");
                        }
                        
                        // 获取当前用户信息
                        $userManager = new SakuraPanel\UserManager();
                        $currentUser = $userManager->getInfoByUser($_SESSION['user']);
                        
                        // 验证旧密码
                        if(!$userManager->checkPassword($oldpass, $currentUser['password'])) {
                            exit("<script>alert('旧密码错误');history.go(-1);</script>");
                        }
                        
                        // 生成新密码和token
                        $hashedPassword = $userManager->generatePassword($newpass);
                        $newToken = substr(md5(sha1(md5($_SESSION['user']) . md5($hashedPassword) . time() . mt_rand(0, 9999999))), 0, 16);
                        
                        // 更新数据库
                        $result1 = Database::update("users", ["password" => $hashedPassword], ["username" => $_SESSION['user']]);
                        $result2 = Database::update("tokens", ["token" => $newToken], ["username" => $_SESSION['user']]);
                        
                        if($result1 === true && $result2 === true) {
                            exit("<script>alert('密码修改成功，请重新登录');location='?page=logout';</script>");
                        } else {
                            exit("<script>alert('密码修改失败，请稍后重试');history.go(-1);</script>");
                        }
				    } else {
				        exit("登录会话已超时，请重新登录");
				    }
				    break;
				case "addproxy":
					$um = new SakuraPanel\UserManager();
					$pm = new SakuraPanel\ProxyManager();
					if($um->isLogged()) {
						$result = $pm->checkRules($_POST);
						if(is_array($result) && isset($result[0])) {
							if($result[0]) {
								if($pm->addProxy($_POST)) {
									exit("隧道创建成功");
								} else {
									exit("隧道创建失败，请联系管理员：" . Database::fetchError());
								}
							} else {
								$msg = $result[1] ?? "未知错误";
								exit(htmlspecialchars($msg));
							}
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "updateuser":
				    $um = new SakuraPanel\UserManager();
				    if ($um->isLogged()) {
				        SakuraPanel\Utils::checkCsrf();
				        $us = $um->getInfoByUser($_SESSION['user']);
				        if ($us['group'] == "admin") {
				            $valid = SakuraPanel\Regex::isValid($_POST, [
				                'id'       => SakuraPanel\Regex::TYPE_NUMBER,
				                'traffic'  => SakuraPanel\Regex::TYPE_NUMBER,
				                'proxies'  => SakuraPanel\Regex::TYPE_NUMBER,
				                'group'    => SakuraPanel\Regex::TYPE_LETTER,
				                'status'   => SakuraPanel\Regex::TYPE_NUMBER,
				            ]);
				            if ($valid === true) {
				                // 处理过期时间
				                $expires_at = isset($_POST['expires_at']) && !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
				                
				                $update = $um->updateUser($_POST['id'], [
				                    'traffic'  => $_POST['traffic'],
				                    'proxies'  => $_POST['proxies'],
				                    'inbound'  => $_POST['inbound'] ?? "",
				                    'outbound' => $_POST['outbound'] ?? "",
				                    'group'    => $_POST['group'],
				                    'status'   => $_POST['status'],
				                    'expires_at' => $expires_at  // 保存过期时间
				                ]);
				                if ($update === true) {
				                    exit("用户资料更新成功！");
				                } else {
				                    Header("HTTP/1.1 404 Not Found");
				                    exit("该用户不存在！{$update}");
				                }
				            } else {
				                Header("HTTP/1.1 404 Not Found");
				                exit("提交的数据不合法！{$valid}");
				            }
				        } else {
				            exit("你没有足够的权限这么做");
				        }
				    } else {
				        exit("登录会话已超时，请重新登录");
				    }
				    break;
				    
				case "updatenode":
					$um = new SakuraPanel\UserManager();
					$nm = new SakuraPanel\NodeManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						$us = $um->getInfoByUser($_SESSION['user']);
						if($us['group'] == "admin") {
							$valid = SakuraPanel\Regex::isValid($_POST, [
								'id'          => SakuraPanel\Regex::TYPE_NUMBER,
								'name'        => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'description' => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'hostname'    => SakuraPanel\Regex::TYPE_HOSTNAME,
								'ip'          => SakuraPanel\Regex::TYPE_IPV4_V6,
								'port'        => SakuraPanel\Regex::TYPE_NUMBER,
								'admin_port'  => SakuraPanel\Regex::TYPE_NUMBER,
								'admin_pass'  => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'token'       => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'group'       => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'status'      => SakuraPanel\Regex::TYPE_NUMBER,
							]);
							if($valid === true) {
								$update = $nm->updateNode($_POST['id'], [
									'id'          => $_POST['id'],
									'name'        => $_POST['name'],
									'description' => $_POST['description'],
									'hostname'    => $_POST['hostname'],
									'ip'          => $_POST['ip'],
									'port'        => $_POST['port'],
									'admin_port'  => $_POST['admin_port'],
									'admin_pass'  => $_POST['admin_pass'],
									'token'       => $_POST['token'],
									'group'       => $_POST['group'],
									'status'      => $_POST['status'],
								]);
								if($update === true) {
									exit("节点信息更新成功！");
								} else {
									Header("HTTP/1.1 404 Not Found");
									exit("该节点不存在！{$update}");
								}
							} else {
								Header("HTTP/1.1 404 Not Found");
								exit("提交的数据不合法！{$valid}");
							}
						} else {
							exit("你没有足够的权限这么做");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "addnode":
					$um = new SakuraPanel\UserManager();
					$nm = new SakuraPanel\NodeManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						$us = $um->getInfoByUser($_SESSION['user']);
						if($us['group'] == "admin") {
							$valid = SakuraPanel\Regex::isValid($_POST, [
								'name'        => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'description' => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'hostname'    => SakuraPanel\Regex::TYPE_HOSTNAME,
								'ip'          => SakuraPanel\Regex::TYPE_IPV4_V6,
								'port'        => SakuraPanel\Regex::TYPE_NUMBER,
								'admin_port'  => SakuraPanel\Regex::TYPE_NUMBER,
								'admin_pass'  => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'token'       => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'group'       => SakuraPanel\Regex::TYPE_NOTEMPTY,
								'status'      => SakuraPanel\Regex::TYPE_NUMBER,
							]);
							if($valid === true) {
								$update = $nm->addNode([
									'name'        => $_POST['name'],
									'description' => $_POST['description'],
									'hostname'    => $_POST['hostname'],
									'ip'          => $_POST['ip'],
									'port'        => $_POST['port'],
									'admin_port'  => $_POST['admin_port'],
									'admin_pass'  => $_POST['admin_pass'],
									'token'       => $_POST['token'],
									'group'       => $_POST['group'],
									'status'      => $_POST['status'],
								]);
								if($update === true) {
									exit("节点添加成功！");
								} else {
									Header("HTTP/1.1 404 Not Found");
									exit("节点添加失败！{$update}");
								}
							} else {
								Header("HTTP/1.1 404 Not Found");
								exit("提交的数据不合法！{$valid}");
							}
						} else {
							exit("你没有足够的权限这么做");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "deletenode":
					$um = new SakuraPanel\UserManager();
					$nm = new SakuraPanel\NodeManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						$us = $um->getInfoByUser($_SESSION['user']);
						if($us['group'] == "admin") {
							if(SakuraPanel\Regex::isValid($_POST, [
								"id" => SakuraPanel\Regex::TYPE_NUMBER
							]) === true) {
								$result = $nm->deleteNode($_POST['id']);
								if($result === true) {
									exit("节点删除成功！");
								} else {
									Header("HTTP/1.1 404 Not Found");
									exit("节点删除失败！{$result}");
								}
							} else {
								Header("HTTP/1.1 404 Not Found");
								exit("提交的数据不合法！{$valid}");
							}
						} else {
							exit("你没有足够的权限这么做");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "updatebroadcast":
					$um = new SakuraPanel\UserManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						$us = $um->getInfoByUser($_SESSION['user']);
						if($us['group'] == "admin") {
							if(isset($_POST['data'])) {
								$result = SakuraPanel\Settings::set("broadcast", $_POST['data']);
								if($result === true) {
									exit("公告更新成功！");
								} else {
									exit("数据更新失败！{$result}");
								}
							} else {
								Header("HTTP/1.1 404 Not Found");
								exit("提交的数据不合法！");
							}
						} else {
							exit("你没有足够的权限这么做");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "updatehelpinfo":
					$um = new SakuraPanel\UserManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						$us = $um->getInfoByUser($_SESSION['user']);
						if($us['group'] == "admin") {
							if(isset($_POST['data'])) {
								$result = SakuraPanel\Settings::set("helpinfo", $_POST['data']);
								if($result === true) {
									exit("帮助更新成功！");
								} else {
									exit("数据更新失败！{$result}");
								}
							} else {
								Header("HTTP/1.1 404 Not Found");
								exit("提交的数据不合法！");
							}
						} else {
							exit("你没有足够的权限这么做");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				case "preview":
					$um = new SakuraPanel\UserManager();
					if($um->isLogged()) {
						SakuraPanel\Utils::checkCsrf();
						include(ROOT . "/core/Parsedown.php");
						$markdown = new Parsedown();
						$markdown->setSafeMode(true);
						$markdown->setBreaksEnabled(true);
						$markdown->setUrlsLinked(true);
						if(isset($_POST['data'])) {
							exit($markdown->text($_POST['data']));
						} else {
							Header("HTTP/1.1 404 Not Found");
							exit("提交的数据不合法！");
						}
					} else {
						exit("登录会话已超时，请重新登录");
					}
					break;
				default:
					Header("HTTP/1.1 404 Not Found");
					exit("Undefined action {$params['action']}");
			}
		}
	}
}
