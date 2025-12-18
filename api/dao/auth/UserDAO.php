<?php


require_once __DIR__ . "/../BaseDao.php";

class UserDAO extends \BaseDao
{
    public function __construct()
    {
        parent::__construct('users');
    }

    public function isValidUsername($username)
    {
        return preg_match('/^[a-zA-Z0-9]+$/', $username) === 1;
    }

    public function isUsernameReserved($username)
    {
        $reservedUsernames = ['about', 'ac', 'access', 'account', 'accounts', 'activate', 'ad', 'add', 'address', 'adm', 'admin', 'administration', 'administrator', 'adult', 'advertising', 'ae', 'af', 'affiliate', 'affiliates', 'ag', 'ai', 'ajax', 'al', 'am', 'an', 'analytics', 'android', 'anon', 'anonymous', 'ao', 'api', 'app', 'apple', 'apps', 'aq', 'ar', 'arabic', 'archive', 'archives', 'as', 'at', 'atom', 'au', 'auth', 'authentication', 'avatar', 'aw', 'awadhi', 'ax', 'az', 'azerbaijani', 'ba', 'backup', 'banner', 'banners', 'bb', 'bd', 'be', 'bengali', 'better', 'bf', 'bg', 'bh', 'bhojpuri', 'bi', 'billing', 'bin', 'bj', 'blog', 'blogs', 'bm', 'bn', 'bo', 'board', 'bot', 'bots', 'br', 'bs', 'bt', 'burmese', 'business', 'bv', 'bw', 'by', 'bz', 'ca', 'cache', 'cadastro', 'calendar', 'campaign', 'cancel', 'careers', 'cart', 'cc', 'cd', 'cf', 'cg', 'cgi', 'ch', 'changelog', 'chat', 'checkout', 'chinese', 'ci', 'ck', 'cl', 'client', 'cliente', 'cm', 'cn', 'co', 'code', 'codereview', 'comercial', 'compare', 'compras', 'config', 'configuration', 'connect', 'contact', 'contest', 'cr', 'create', 'cs', 'css', 'cu', 'cv', 'cvs', 'cx', 'cy', 'cz', 'dashboard', 'data', 'db', 'dd', 'de', 'delete', 'demo', 'design', 'designer', 'dev', 'devel', 'dir', 'direct', 'direct_messages', 'directory', 'dj', 'dk', 'dm', 'do', 'doc', 'docs', 'documentation', 'domain', 'download', 'downloads', 'dutch', 'dz', 'ec', 'ecommerce', 'edit', 'editor', 'edits', 'ee', 'eg', 'eh', 'email', 'employment', 'english', 'enterprise', 'er', 'es', 'et', 'eu', 'exchange', 'facebook', 'faq', 'farsi', 'favorite', 'favorites', 'feed', 'feedback', 'feeds', 'fi', 'file', 'files', 'fj', 'fk', 'fleet', 'fleets', 'flog', 'fm', 'fo', 'follow', 'followers', 'following', 'forum', 'forums', 'fr', 'free', 'french', 'friend', 'friends', 'ftp', 'ga', 'gadget', 'gadgets', 'games', 'gan', 'gb', 'gd', 'ge', 'german', 'gf', 'gg', 'gh', 'gi', 'gist', 'git', 'github', 'gl', 'gm', 'gn', 'google', 'gp', 'gq', 'gr', 'group', 'groups', 'gs', 'gt', 'gu', 'guest', 'gujarati', 'gw', 'gy', 'hakka', 'hausa', 'help', 'hindi', 'hk', 'hm', 'hn', 'home', 'homepage', 'host', 'hosting', 'hostmaster', 'hostname', 'hpg', 'hr', 'ht', 'html', 'http', 'httpd', 'https', 'hu', 'id', 'idea', 'ideas', 'ie', 'il', 'im', 'image', 'images', 'imap', 'img', 'in', 'index', 'indice', 'info', 'information', 'intranet', 'invitations', 'invite', 'io', 'ipad', 'iphone', 'iq', 'ir', 'irc', 'is', 'it', 'italian', 'japanese', 'java', 'javanese', 'javascript', 'je', 'jinyu', 'jm', 'jo', 'job', 'jobs', 'jp', 'js', 'json', 'kannada', 'ke', 'kg', 'kh', 'ki', 'km', 'kn', 'knowledgebase', 'korean', 'kp', 'kr', 'kw', 'ky', 'kz', 'la', 'language', 'languages', 'lb', 'lc', 'li', 'list', 'lists', 'lk', 'local', 'localhost', 'log', 'login', 'logout', 'logs', 'lr', 'ls', 'lt', 'lu', 'lv', 'ly', 'ma', 'mail', 'mail1', 'mail2', 'mail3', 'mail4', 'mail5', 'mailer', 'mailing', 'maithili', 'malayalam', 'manager', 'mandarin', 'map', 'maps', 'marathi', 'marketing', 'master', 'mc', 'md', 'me', 'media', 'message', 'messenger', 'mg', 'mh', 'microblog', 'microblogs', 'min-nan', 'mine', 'mis', 'mk', 'ml', 'mm', 'mn', 'mo', 'mob', 'mobile', 'mobilemail', 'movie', 'movies', 'mp', 'mp3', 'mq', 'mr', 'ms', 'msg', 'msn', 'mt', 'mu', 'music', 'musicas', 'mv', 'mw', 'mx', 'my', 'mysql', 'mz', 'na', 'name', 'named', 'nc', 'ne', 'net', 'network', 'new', 'news', 'newsletter', 'nf', 'ng', 'ni', 'nick', 'nickname', 'nl', 'no', 'notes', 'noticias', 'np', 'nr', 'ns', 'ns1', 'ns2', 'ns3', 'ns4', 'nu', 'nz', 'oauth', 'oauth_clients', 'offers', 'old', 'om', 'online', 'openid', 'operator', 'order', 'orders', 'organizations', 'oriya', 'pa', 'page', 'pager', 'pages', 'panel', 'panjabi', 'password', 'pda', 'pe', 'perl', 'pf', 'pg', 'ph', 'photo', 'photoalbum', 'photos', 'php', 'pic', 'pics', 'pk', 'pl', 'plans', 'plugin', 'plugins', 'pm', 'pn', 'polish', 'pop', 'pop3', 'popular', 'portuguese', 'post', 'postfix', 'postmaster', 'posts', 'pr', 'privacy', 'profile', 'project', 'projects', 'promo', 'ps', 'pt', 'pub', 'public', 'put', 'pw', 'py', 'python', 'qa', 'random', 're', 'recruitment', 'register', 'registration', 'remove', 'replies', 'repo', 'ro', 'romanian', 'root', 'rs', 'rss', 'ru', 'ruby', 'russian', 'rw', 'sa', 'sale', 'sales', 'sample', 'samples', 'save', 'sb', 'sc', 'script', 'scripts', 'sd', 'se', 'search', 'secure', 'security', 'send', 'serbo-croatian', 'service', 'sessions', 'setting', 'settings', 'setup', 'sftp', 'sg', 'sh', 'shop', 'si', 'signin', 'signup', 'sindhi', 'site', 'sitemap', 'sites', 'sj', 'sk', 'sl', 'sm', 'smtp', 'sn', 'so', 'soporte', 'spanish', 'sql', 'sr', 'ss', 'ssh', 'ssl', 'ssladmin', 'ssladministrator', 'sslwebmaster', 'st', 'stage', 'staging', 'start', 'stat', 'static', 'stats', 'status', 'store', 'stores', 'stories', 'styleguide', 'su', 'subdomain', 'subscribe', 'subscriptions', 'sunda', 'suporte', 'support', 'sv', 'svn', 'sy', 'sysadmin', 'sysadministrator', 'system', 'sz', 'tablet', 'tablets', 'talk', 'tamil', 'task', 'tasks', 'tc', 'td', 'tech', 'telnet', 'telugu', 'terms', 'test', 'test1', 'test2', 'test3', 'teste', 'tests', 'tf', 'tg', 'th', 'thai', 'theme', 'themes', 'tj', 'tk', 'tl', 'tm', 'tmp', 'tn', 'to', 'todo', 'tools', 'tour', 'tp', 'tr', 'translations', 'trends', 'tt', 'turkish', 'tv', 'tw', 'twitter', 'twittr', 'tz', 'ua', 'ug', 'uk', 'ukrainian', 'unfollow', 'unsubscribe', 'update', 'upload', 'urdu', 'url', 'us', 'usage', 'user', 'username', 'usuario', 'uy', 'uz', 'va', 'vc', 've', 'vendas', 'vg', 'vi', 'video', 'videos', 'vietnamese', 'visitor', 'vn', 'vu', 'weather', 'web', 'webmail', 'webmaster', 'website', 'websites', 'webstats', 'wf', 'widget', 'widgets', 'wiki', 'win', 'workshop', 'ws', 'wu', 'ww', 'wws', 'www', 'www1', 'www2', 'www3', 'www4', 'www5', 'www6', 'www7', 'wwws', 'wwww', 'xfn', 'xiang', 'xml', 'xmpp', 'xmppSuggest', 'xpg', 'xxx', 'yaml', 'ye', 'yml', 'yoruba', 'you', 'yourdomain', 'yourname', 'yoursite', 'yourusername', 'yt', 'yu', 'za', 'zm', 'zw'];;
        return in_array(strtolower($username), $reservedUsernames);
    }

    public function isPhoneNumberTaken($phoneNumber)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM users WHERE phone_number = :phone_number";
            $params = [':phone_number' => $phoneNumber];
            $result = $this->query_unique($query, $params);
            return $result && $result['count'] > 0;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error checking phone number: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function getById($id)
    {
        $result = $this->get_by_id($id, 'id');
        return $result[0] ?? null;
    }

    public function getUserByEmail($email)
    {
        try {
            $query = "SELECT * FROM users WHERE email = :email";
            $params = [':email' => $email];
            return $this->query_unique($query, $params);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error getting user by email: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function getUserByUsername($username)
    {
        try {
            $query = "SELECT * FROM users WHERE username = :username";
            $params = [':username' => $username];
            return $this->query_unique($query, $params);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error getting user by username: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function updateUserVerificationStatus($userId, $isVerified = 1)
    {
        try {
            $entity = ['is_email_verified' => $isVerified];
            $this->update($entity, $userId);
            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error updating user verification status: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function updatePassword($userId, $hashedPassword)
    {
        try {
            $entity = ['password' => $hashedPassword];
            $this->update($entity, $userId);
            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error updating password: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function updatePhoneNumber($userId, $phoneNumber, $region)
    {
        try {
            $entity = ['phone_number' => $phoneNumber, 'region' => $region];
            $this->update($entity, $userId);
            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error updating phone number: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function authenticateUser($login, $password)
    {
        try {
            $user = $this->findUser($login);

            if (!$user) {
                return false;
            }

            if (!password_verify($password, $user['password'])) {
                return false;
            }

            return $user;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error authenticating user: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function logLoginAttempt($login, $status)
    {
        try {
            $user = $this->findUser($login);

            // If user is found, include user_id in the query
            if ($user && isset($user['id'])) {
                $query = "INSERT INTO login_logs (login, user_id, ip_address, user_agent, status, created_at) 
                          VALUES (:login, :user_id, :ip_address, :user_agent, :status, :current_time)";
                $params = [
                    ':login' => $login,
                    ':user_id' => $user['id'],
                    ':ip_address' => $_SERVER['REMOTE_ADDR'],
                    ':user_agent' => $_SERVER['HTTP_USER_AGENT'],
                    ':status' => $status,
                    ':current_time' => date('Y-m-d H:i:s')
                ];
            } else {
                // If user is not found, don't include user_id in the query
                $query = "INSERT INTO login_logs (login, ip_address, user_agent, status, created_at) 
                          VALUES (:login, :ip_address, :user_agent, :status, :current_time)";
                $params = [
                    ':login' => $login,
                    ':ip_address' => $_SERVER['REMOTE_ADDR'],
                    ':user_agent' => $_SERVER['HTTP_USER_AGENT'],
                    ':status' => $status,
                    ':current_time' => date('Y-m-d H:i:s')
                ];
            }

            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error logging login attempt: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function needsCaptcha($login)
    {
        try {
            $user = $this->findUser($login);
            $userId = ($user && isset($user['id'])) ? $user['id'] : -1;

            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $query = "SELECT COUNT(*) as count FROM login_logs 
                          WHERE ip_address = :ip_address AND status = 'failed'
                          AND (user_id = :user_id OR login = :login)
                          AND created_at > DATE_SUB(:current_time, INTERVAL 5 MINUTE)";
            $params = [':ip_address' => $ipAddress, ':user_id' => $userId, ':login' => $login, ':current_time' => date('Y-m-d H:i:s')];
            $result = $this->query_unique($query, $params);

            if ($result['count'] >= 3) {
                return true;
            }
            return false;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error checking CAPTCHA requirement: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function registerUser($userData)
    {
        try {
            $entity = [
                'name' => $userData['name'],
                'surname' => $userData['surname'],
                'email' => $userData['email'],
                'username' => $userData['username'],
                'password' => $userData['password'],
                'phone_number' => $userData['phoneNumber'],
                'region' => $userData['region'] ?? 'BA',
                'is_email_verified' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            return $this->insert($entity);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error registering user: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function findUser($login)
    {
        try {
            $user = null;
            if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
                $user = $this->getUserByEmail($login);
            } else {
                $user = $this->getUserByUsername($login);
            }

            return $user;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error finding user: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function isFirstSuccessfulLogin($email, $userName)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM login_logs 
                          WHERE status = 'success'
                          AND (login = :login OR login = :user_name)";
            $params = [':login' => $email, ':user_name' => $userName];
            $result = $this->query_unique($query, $params);

            return $result['count'] === 0;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error checking first successful login: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    private function insert($entity)
    {
        try {
            $query = "INSERT INTO users (";
            foreach ($entity as $column => $value) {
                $query .= $column . ', ';
            }
            $query = substr($query, 0, -2);
            $query .= ") VALUES (";
            foreach ($entity as $column => $value) {
                $query .= ":" . $column . ', ';
            }
            $query = substr($query, 0, -2);
            $query .= ")";

            $stmt = $this->connection->prepare($query);
            $stmt->execute($entity);
            $id = $this->connection->lastInsertId();
            return $id;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error inserting record: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }
}
