<?php

require_once(__DIR__ . "/vendor/autoload.php");

use Jumbojett\OpenIDConnectClient;
use Jumbojett\OpenIDConnectClientException;

/**
 * SurfConextLimeSurveyAuth
 */
class SurfConextLimeSurveyAuth extends AuthPluginBase
{
    /**
     * @var string
     */
    protected $storage = 'DbStorage';

    /**
     * @var array
     */
    protected $settings = [
        'info' => [
            'type' => 'info',
            'content' => '<h1>OpenID Connect</h1><p>Please provide the following settings.</br>If necessary settings are missing, the default authdb login will be shown.</p>'
        ],
        'forceOIDCLogin' => [
            'type' => 'boolean',
            'label' => 'Force OIDC Login',
            'help' => 'When true, all users have to login using OIDC, if false, they can still use the regular AuthDB method',
            'default' => true
        ],
        'loginFormOIDCIntroText' => [
            'type' => 'string',
            'label' => 'Login Form Intro Text',
            'help' => 'The text displayed in the intro text of the login form.',
            'default' => 'Use the button below to login into LimeSurvey using SURFconext'
        ],
        'loginFormOIDCBtnText' => [
            'type' => 'string',
            'label' => 'Login Form Button Text',
            'help' => 'The text displayed in the button text of the login form.',
            'default' => 'Login using SURFconext'
        ],
        'providerURL' => [
            'type' => 'string',
            'label' => 'Provider URL',
            'help' => 'Required',
            'default' => ''
        ],
        'clientID' => [
            'type' => 'string',
            'label' => 'Client ID',
            'help' => 'Required',
            'default' => ''
        ],
        'clientSecret' => [
            'type' => 'string',
            'label' => 'Client Secret',
            'help' => 'Required',
            'default' => ''
        ],
        'scope' => [
            'type' => 'string',
            'label' => 'Scope',
            'help' => 'Required',
            'default' => ''
        ],
        'acrValues' => [
            'type' => 'string',
            'label' => 'Extra ACR Values to set',
            'help' => 'Optional, can be used to force 2FA for example',
            'default' => ''
        ],
        'attributeUsername' => [
            'type' => 'string',
            'label' => 'OIDC Attribute Username',
            'help' => 'Required',
            'default' => 'username'
        ],
        'attributeGivenName' => [
            'type' => 'string',
            'label' => 'OIDC Attribute GivenName',
            'help' => 'Required',
            'default' => 'givenName'
        ],
        'attributeFamilyName' => [
            'type' => 'string',
            'label' => 'OIDC Attribute FamilyName',
            'help' => 'Required',
            'default' => 'familyName'
        ],
        'attributeEmail' => [
            'type' => 'string',
            'label' => 'OIDC Attribute GivenName',
            'help' => 'Required',
            'default' => 'email'
        ],
        'redirectURL' => [
            'type' => 'string',
            'label' => 'Redirect URL',
            'help' => 'The Redirect URL.',
            'default' => '',
            'htmlOptions' => [
                'readOnly' => true,
            ]
        ],
        'postLogoutCallBackURL' => [
            'type' => 'string',
            'label' => 'Post Logout CallBack URL',
            'help' => 'Post Logout CallBack.',
            'default' => '',
            'htmlOptions' => [
                'readOnly' => true,
            ]
        ],
        'defaultRoleFilterOnOrganization' => [
            'type' => 'string',
            'label' => 'Default Organisation Filter (schac_home_organization in Surfconext)',
            'help' => 'Name of the organization the user has to belong to in order to be assigned the default role. If empty, the default role is assigned to all users. Users from other organizations don\'t get the a default role.',
            'default' => ''
        ],
        'defaultRoleFilterOnDepartment' => [
            'type' => 'string',
            'label' => 'Default Faculty Filter (ou in  Surfconext)',
            'help' => 'Name of the department the user has to belong to in order to be assigned the default role. If empty, the default role is assigned to all users. Users from other organizations don\'t get the a default role.',
            'default' => ''
        ],
        'defaultAttributeGroup' => [
            'type' => 'string',
            'label' => 'Group attribute',
            'help' => 'Name of attribute from Surfconext to add User to on login',
            'default' => 'ou'
        ],
        'defaultRole' => [
            'type' => 'string',
            'label' => 'Default Role',
            'help' => 'Name of the default role assigned to a new user.',
            'default' => ''
        ]
    ];

    /**
     * @var string
     */
    static protected $description = 'OpenID Connect Authentication Plugin for LimeSurvey using SURFconext';

    /**
     * @var string
     */
    static protected $name = 'SurfConextLimeSurveyAuth';

    /**
     * @return void
     */
    public function init(): void
    {
        $this->subscribe('getGlobalBasePermissions');
        $this->subscribe('beforeActivate');
        $this->subscribe('beforeLogin');
        $this->subscribe('newUserSession');

        // logout related
        $this->subscribe('afterLogout');
        $this->subscribe('beforeLogout');

        if (!$this->get('forceOIDCLogin', null, null, false)) {
            $this->subscribe('newLoginForm');
        }
    }

    /**
     * getGlobalBasePermissions
     *
     * Add AuthLDAP Permission to global Permission
     */
    public function getGlobalBasePermissions(): void
    {
        $this->getEvent()->append('globalBasePermissions', array(
            'auth_surf_conext' => array(
                'create' => false,
                'update' => false,
                'delete' => false,
                'import' => false,
                'export' => false,
                'title' => gT("Use SURFConext authentication"),
                'description' => gT("Use SURFConext authentication"),
                'img' => 'usergroup'
            ),
        ));
    }

    /**
     * @return OpenIDConnectClient
     */
    private function getOIDCClient(): ?OpenIDConnectClient
    {
        $providerURL = $this->get('providerURL', null, null, false);
        $clientID = $this->get('clientID', null, null, false);
        $clientSecret = $this->get('clientSecret', null, null, false);

        if (!$providerURL || !$clientSecret || !$clientID) {
            return null;
        }

        $oidc = new OpenIDConnectClient(
            $providerURL,
            $clientID,
            $clientSecret
        );

        $oidc->addScope(explode(',', $this->get('scope', null, null, [])));

        $acrValues = $this->get('acrValues', null, null, false);

        if ($acrValues) {
            $oidc->addAuthParam(['acr_values' => $acrValues]);
        }

        $oidc->setRedirectURL($this->get('redirectURL', null, null, false));

        return $oidc;
    }

    /**
     * @param $oidc
     * @param $name
     * @return false|mixed|null
     * @throws Exception
     */
    private function getAttribute($oidc, $name, $array = false): mixed
    {
        $attributeName = $this->get($name, null, null, false);

        if (!$attributeName) {
            throw new Exception('Missing attribute name: ' . $name);
        }

        $attribute = $oidc->requestUserInfo($attributeName);

        if ($array) {
            return $attribute;
        }

        if (is_array($attribute)) {
            return current($attribute);
        }

        return $attribute;
    }

    /**
     * Ensures every given group name exists (creating it when necessary)
     * and makes sure the user is a member of each of them.
     *
     * @param User $user
     * @param string|array $group One group name, or an array of group names
     * @return void
     */
    private function addUserToGroups(User $user, $group): void
    {
        $groups = is_array($group) ? $group : [$group];

        foreach ($groups as $groupName) {
            $groupName = trim((string) $groupName);

            if ($groupName === '') {
                continue;
            }
            // Plak alle hoofdletters en letters voorafgegaan aan een spatie aan elkaar
            preg_match_all('/\p{Lu}|(?<=\s)\p{L}/u', $groupName, $matches);
            $groupName = mb_strtoupper(implode('', $matches[0]), 'UTF-8');

            // Group name is limited to 20 characters (see UserGroup model rules).
            $groupName = substr($groupName, 0, 20);

            $userGroup = UserGroup::model()->findByAttributes(['name' => $groupName]);

            if (empty($userGroup)) {
                $userGroup = new UserGroup();
                $userGroup->name = $groupName;
                $userGroup->description = $groupName;
                // Group is owned by the admin.
                $userGroup->owner_id = 1;
                $userGroup->save();
            }

            if (!empty($userGroup) && !$userGroup->hasUser($user->uid)) {
                $userGroup->addUser($user->uid);
            }
        }
    }

    /**
     * @return void
     */
    public function beforeActivate(): void
    {
        $baseURL = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $basePath = preg_split("/\/pluginmanager/", $_SERVER['REQUEST_URI'] ?? '');

        $this->set('redirectURL', $baseURL . ($basePath[0] ?? '') . "/authentication/sa/login?oidc=true");
        $this->set('postLogoutCallBackURL', $baseURL . ($basePath[0] ?? '') . "/authentication/sa/logout");
    }

    /**
     * newLoginForm
     */
    public function newLoginForm(): void
    {
        $authTypeBase = $this->get('authtype_base', null, null, 'Authdb');

        $loginFormContent = '<div style="text-align:left; padding-bottom: 10px; margin-bottom: 10px; border-bottom: dashed 1px #000;">'.$this->get('loginFormOIDCIntroText').'<br /><br /><a class="btn btn-warning" href="?oidc=true" title="OIDC Login">'.$this->get('loginFormOIDCBtnText').'</a></><br></div>';

        $this
            ->getEvent()
            ->getContent($authTypeBase)
            ->addContent($loginFormContent, 'prepend');
    }

    /**
     * @return void
     */
    public function beforeLogin(): void
    {
        if(!$this->get('forceOIDCLogin', null, null, false)) {
            if(!(isset($_GET['oidc']) && $_GET['oidc'] === 'true')) {
                return;
            }
        }

        $oidc = $this->getOIDCClient();
        $oidc->addAuthParam([
            'prompt' => 'login',
        ]);

        if (is_null($oidc) || isset($_REQUEST['error'])) {
            return;
        }

        /* @var $authEvent LimeSurvey\PluginManager\PluginEvent */
        $authEvent = $this->getEvent();

        try {
            if ($oidc->authenticate()) {
                $username = $this->getAttribute($oidc, 'attributeUsername');
                $givenName = $this->getAttribute($oidc, 'attributeGivenName');
                $familyName = $this->getAttribute($oidc, 'attributeFamilyName');
                $email = $this->getAttribute($oidc, 'attributeEmail');
                $groups = $this->getAttribute($oidc, 'defaultAttributeGroup', true);

                $user = $this->api->getUserByName($username);

                if (empty($user)) {
                    $user = new User();
                    $user->users_name = $username;
                    $user->setPassword(createPassword());
                    $user->full_name = $givenName . ' ' . $familyName;
                    $user->parent_id = 1;
                    $user->lang = $this->api->getConfigKey('defaultlang', 'en');
                    $user->email = $email;

                    if ($user->save()) {
                        // set default permissions
                        Permission::model()->setGlobalPermission($user->uid, 'auth_surf_conext');

                        // get the user's organization from the OIDC response
                        $department = $oidc->requestUserInfo('ou') ?? "";
                        $organization = $oidc->requestUserInfo('schac_home_organization') ?? "";

                        $allowedOrganization = $this->get('defaultRoleFilterOnOrganization', null, null, false);
                        $allowedDepartment = $this->get('defaultRoleFilterOnDepartment', null, null, false);

                        $userIsAllowedRole = false;

                        if($allowedOrganization === $organization) {
                            if(is_null($allowedDepartment) | empty($allowedDepartment)) {
                                // Whe allow everybody from the allowedOrganization.
                                $userIsAllowedRole = true;
                            }
                            if (is_array($department) && in_array($allowedDepartment, $department)) {
                                $userIsAllowedRole = true;
                            }
                            if (is_string($department) && $department === $allowedDepartment) {
                                $userIsAllowedRole = true;
                            }
                        }

                        if ($userIsAllowedRole) {
                            // find the permissionTemplate aka Role
                            $role = Permissiontemplates::model()->findByAttributes(['name' => $this->get('defaultRole', null, null, false)]);

                            if ($role) {
                                $role->applyToUser($user->uid);
                            }
                        }

                        // send an email with a welcome message
                        $passwordManagement = new \LimeSurvey\Models\Services\PasswordManagement($user);
                        $passwordManagement->sendPasswordLinkViaEmail(\LimeSurvey\Models\Services\PasswordManagement::EMAIL_TYPE_REGISTRATION);
                    } else {
                        $this->setAuthFailure(self::ERROR_USERNAME_INVALID, gT('Unable to create user'), $authEvent);
                        return;
                    }
                }

                // store IdToken, used to sign out later on
                $_SESSION['oidcIDToken'] = $oidc->getIdToken();

                if (!empty($groups)) {
                    $this->addUserToGroups($user, $groups);
                }

                $this->setUsername($user->users_name);
                $this->setAuthPlugin();

                return;
            }
        } catch (Throwable $error) {
            // Error occurred during authentication process, redirect to authdb login.
            $this->setAuthFailure(self::ERROR_AUTH_METHOD_INVALID, gT($error->getMessage()), $authEvent);
            return;
        }
    }

    /**
     * @return void
     */
    public function newUserSession(): void
    {
        $identity = $this->getEvent()->get('identity');

        if ($identity->plugin != 'SurfConextLimeSurveyAuth') {
            return;
        }

        $user = $this->api->getUserByName($this->getUsername());

        // Shouldn't happen, but just to be sure.
        if (empty($user)) {
            $this->setAuthFailure(self::ERROR_UNKNOWN_IDENTITY, gT('User not found.'));
        } else {
            $this->setAuthSuccess($user);
        }
    }

    /**
     * @return void
     * @throws OpenIDConnectClientException
     */
    public function beforeLogout(): void
    {
        $oidcIDToken = $_SESSION['oidcIDToken'] ?? null;
        $username = $this->getLogoutUsername();

        if (empty($oidcIDToken)) {
            $this->destroyLocalSession($username);
            return;
        }

        $oidc = $this->getOIDCClient();
        $redirect = $this->get('postLogoutCallBackURL', null, null, false);
        unset($_SESSION['oidcIDToken']);

        // Remove local session rows before redirecting to the IdP (signOut() exits).
        $this->destroyLocalSession($username);

        if ($oidc === null) {
            return;
        }

        try {
            $oidc->signOut($oidcIDToken, $redirect);
        } catch (OpenIDConnectClientException $e) {
            return;
        }
    }

    /**
     * @return void
     */
    public function afterLogout(): void
    {
        // Covers normal logout and the post-logout callback from the IdP.
        $this->destroyLocalSession(null);
        Yii::app()->getRequest()->redirect('/', true, 302);
    }

    /**
     * Remove the local web session record and matching API session records.
     */
    private function destroyLocalSession(?string $username): void
    {
        $sessionId = (string) session_id();
        $sessionTable = '{{sessions}}';

        try {
            $session = Yii::app()->getComponent('session');
            $isStarted = session_status() === PHP_SESSION_ACTIVE;

            if ($session !== null) {
                if (property_exists($session, 'sessionTableName') && !empty($session->sessionTableName)) {
                    $sessionTable = $session->sessionTableName;
                }
                if (method_exists($session, 'getIsStarted') && $session->getIsStarted()) {
                    $isStarted = true;
                }
                if ($sessionId === '' && $isStarted && method_exists($session, 'getSessionID')) {
                    $sessionId = (string) $session->getSessionID();
                }
                if ($isStarted && method_exists($session, 'destroy')) {
                    $session->destroy();
                } elseif ($isStarted && session_status() === PHP_SESSION_ACTIVE) {
                    @session_destroy();
                }
            } elseif (session_status() === PHP_SESSION_ACTIVE) {
                @session_destroy();
            }
        } catch (Throwable $e) {
            // Prevent a failed destruction from persisting authenticated session data.
            $_SESSION = [];
        }

        $sessionId = $sessionId !== '' ? $sessionId : (string) session_id();
        $this->deleteSessionRow($sessionTable, $sessionId);
        $this->cleanupApiSessionRecords($username, $sessionTable);
    }

    private function deleteSessionRow(string $sessionTable, string $sessionId): void
    {
        if ($sessionId === '' || Yii::app()->getComponent('db') === null) {
            return;
        }
        foreach (array_unique([$sessionTable, '{{sessions}}']) as $table) {
            try {
                Yii::app()->db->createCommand()->delete($table, 'id=:id', [':id' => $sessionId]);
            } catch (Throwable $e) {
                // Table may not exist.
            }
        }
    }

    private function getLogoutUsername(): ?string
    {
        try {
            $user = Yii::app()->getComponent('user', false);
            if ($user !== null && !$user->getIsGuest()) {
                $name = $user->getName();
                if (is_string($name) && $name !== '') {
                    return $name;
                }
            }
        } catch (Throwable $e) {
            // Ignore.
        }
        return null;
    }

    /**
     * Best-effort cleanup for REST API Session-model rows (7-day expiry).
     */
    private function cleanupApiSessionRecords(?string $username, string $sessionTable): void
    {
        if ($username === null || $username === '') {
            return;
        }

        try {
            if (class_exists('Session', true)) {
                Session::model()->deleteAll('data=:data', [':data' => $username]);
            }
        } catch (Throwable $e) {
            // Fall back to table delete below.
        }

        // API session rows may be stored in a session table (data = username).
        foreach (array_unique([$sessionTable, '{{session}}', '{{sessions}}']) as $table) {
            try {
                if (Yii::app()->getComponent('db') !== null) {
                    Yii::app()->db->createCommand()->delete($table, 'data=:data', [':data' => $username]);
                }
            } catch (Throwable $e) {
                // Table may not exist in this LimeSurvey version.
            }
        }
    }

    /**
     * @inheritdoc
     */
    public static function getAuthMethodName(): string
    {
        // Using string literal here so it can be picked by translation bot
        return gT('SURFConext Connect Authentication');
    }
}

?>
