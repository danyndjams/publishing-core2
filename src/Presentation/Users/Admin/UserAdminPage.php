<?php
// src/Presentation/Users/Admin/UserAdminPage.php

namespace RaphaPublishing\Presentation\Users\Admin;

use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;
use RaphaPublishing\Domain\Users\ValueObject\UserStatus;
use RaphaPublishing\Domain\Users\ValueObject\UserType;
use RaphaPublishing\Application\Users\UseCases\CreateUser;
use RaphaPublishing\Application\Users\UseCases\AssignRole;
use RaphaPublishing\Application\Users\UseCases\CheckPermission;
use RaphaPublishing\Application\Users\DTO\UserData;

class UserAdminPage
{
    private UserRepositoryInterface $userRepository;
    private RoleRepositoryInterface $roleRepository;
    private CreateUser $createUser;
    private AssignRole $assignRole;

    public function __construct(
        UserRepositoryInterface $userRepository,
        RoleRepositoryInterface $roleRepository,
        CreateUser $createUser,
        AssignRole $assignRole
    ) {
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
        $this->createUser = $createUser;
        $this->assignRole = $assignRole;
    }

    public function render(): void
    {
        $action = $_GET['action'] ?? 'list';
        $id = (int)($_GET['id'] ?? 0);

        switch ($action) {
            case 'add':
                $this->renderAddForm();
                break;
            case 'edit':
                $this->renderEditForm($id);
                break;
            case 'delete':
                $this->handleDelete($id);
                break;
            default:
                $this->renderList();
                break;
        }
    }

    private function renderList(): void
    {
        $page = (int)($_GET['paged'] ?? 1);
        $perPage = 20;
        $search = $_GET['s'] ?? '';
        
        $users = $this->userRepository->findAll($page, $perPage);
        $total = $this->userRepository->count();
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">👥 Utilisateurs RAPHA</h1>
            <a href="admin.php?page=rapha-users&action=add" class="page-title-action">➕ Ajouter un utilisateur</a>
            
            <hr class="wp-header-end">
            
            <?php $this->showMessages(); ?>
            
            <div style="margin: 20px 0;">
                <form method="get">
                    <input type="hidden" name="page" value="rapha-users">
                    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Rechercher un utilisateur...">
                    <button type="submit" class="button">🔍 Rechercher</button>
                </form>
            </div>
            
            <?php if (empty($users)): ?>
                <div style="background: #fff; padding: 40px; text-align: center; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="font-size: 18px; color: #787c82;">👥 Aucun utilisateur RAPHA pour le moment.</p>
                    <p style="color: #787c82;">Les utilisateurs sont synchronisés avec WordPress.</p>
                    <a href="admin.php?page=rapha-users&action=add" class="button button-primary">➕ Ajouter votre premier utilisateur</a>
                </div>
            <?php else: ?>
                <div style="background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden;">
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Nom</th>
                                <th style="width: 200px;">Email</th>
                                <th style="width: 120px;">Type</th>
                                <th style="width: 120px;">Statut</th>
                                <th style="width: 150px;">Rôles</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo esc_html($user->getId()); ?></td>
                                    <td>
                                        <strong><?php echo esc_html($user->getDisplayName()); ?></strong>
                                        <br><small style="color: #787c82;">WP ID: #<?php echo esc_html($user->getWpUserId()); ?></small>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo esc_attr($user->getEmail()); ?>">
                                            <?php echo esc_html($user->getEmail()); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span style="background: #f0f0f1; padding: 4px 12px; border-radius: 12px; font-size: 12px;">
                                            <?php echo esc_html($user->getType()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($user->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($user->getStatus()->getColor()); ?>; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                            <?php echo esc_html($user->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php foreach ($user->getRoles() as $role): ?>
                                            <span style="background: #e0e0e0; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin: 2px; display: inline-block;">
                                                <?php echo esc_html($role); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?page=rapha-users&action=edit&id=<?php echo esc_attr($user->getId()); ?>" class="button button-small">✏️ Éditer</a>
                                        <a href="admin.php?page=rapha-users&action=delete&id=<?php echo esc_attr($user->getId()); ?>" class="button button-small" style="color: #d63638;" onclick="return confirm('Supprimer définitivement cet utilisateur ?')">🗑️</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php
                $totalPages = ceil($total / $perPage);
                if ($totalPages > 1):
                ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo paginate_links([
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'total' => $totalPages,
                            'current' => $page
                        ]);
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private function renderAddForm(): void
    {
        $types = UserType::getAll();
        $roles = $this->roleRepository->findAll();
        $statuses = UserStatus::getAll();
        ?>
        <div class="wrap">
            <h1>👥 Ajouter un utilisateur</h1>
            
            <form method="post" action="" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_user_action', 'rapha_user_nonce'); ?>
                <input type="hidden" name="action" value="add_user">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="email">Email *</label></th>
                        <td>
                            <input type="email" id="email" name="email" class="regular-text" required>
                            <p class="description">Cet email sera utilisé comme identifiant de connexion.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="display_name">Nom d'affichage *</label></th>
                        <td>
                            <input type="text" id="display_name" name="display_name" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="first_name">Prénom</label></th>
                        <td>
                            <input type="text" id="first_name" name="first_name" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="last_name">Nom</label></th>
                        <td>
                            <input type="text" id="last_name" name="last_name" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="type">Type d'utilisateur *</label></th>
                        <td>
                            <select id="type" name="type" required>
                                <option value="">Sélectionner un type</option>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?php echo esc_attr($type); ?>">
                                        <?php echo esc_html((new UserType($type))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>">
                                        <?php echo esc_html((new UserStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="roles">Rôles</label></th>
                        <td>
                            <select id="roles" name="roles[]" multiple style="height: 100px; width: 100%; max-width: 400px;">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo esc_attr($role->getSlug()); ?>">
                                        <?php echo esc_html($role->getName()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Maintenez Ctrl (ou Cmd) pour sélectionner plusieurs rôles.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Enregistrer</button>
                    <a href="admin.php?page=rapha-users" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function renderEditForm(int $id): void
    {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            echo '<div class="wrap"><div class="notice notice-error"><p>Utilisateur non trouvé.</p></div></div>';
            return;
        }

        $types = UserType::getAll();
        $roles = $this->roleRepository->findAll();
        $statuses = UserStatus::getAll();
        ?>
        <div class="wrap">
            <h1>👥 Modifier l'utilisateur</h1>
            
            <form method="post" action="" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_user_action', 'rapha_user_nonce'); ?>
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" value="<?php echo esc_attr($user->getId()); ?>">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="email">Email *</label></th>
                        <td>
                            <input type="email" id="email" name="email" class="regular-text" value="<?php echo esc_attr($user->getEmail()); ?>" required>
                            <p class="description">Cet email sera utilisé comme identifiant de connexion.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="display_name">Nom d'affichage *</label></th>
                        <td>
                            <input type="text" id="display_name" name="display_name" class="regular-text" value="<?php echo esc_attr($user->getDisplayName()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="first_name">Prénom</label></th>
                        <td>
                            <input type="text" id="first_name" name="first_name" class="regular-text" value="<?php echo esc_attr($user->getFirstName() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="last_name">Nom</label></th>
                        <td>
                            <input type="text" id="last_name" name="last_name" class="regular-text" value="<?php echo esc_attr($user->getLastName() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="type">Type d'utilisateur *</label></th>
                        <td>
                            <select id="type" name="type" required>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?php echo esc_attr($type); ?>" <?php selected($user->getType()->getValue(), $type); ?>>
                                        <?php echo esc_html((new UserType($type))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>" <?php selected($user->getStatus()->getValue(), $status); ?>>
                                        <?php echo esc_html((new UserStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="roles">Rôles</label></th>
                        <td>
                            <select id="roles" name="roles[]" multiple style="height: 100px; width: 100%; max-width: 400px;">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo esc_attr($role->getSlug()); ?>" <?php echo in_array($role->getSlug(), $user->getRoles()) ? 'selected' : ''; ?>>
                                        <?php echo esc_html($role->getName()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Maintenez Ctrl (ou Cmd) pour sélectionner plusieurs rôles.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Mettre à jour</button>
                    <a href="admin.php?page=rapha-users" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function handleDelete(int $id): void
    {
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'rapha_delete_user_' . $id)) {
            wp_die('Nonce invalide.');
        }

        try {
            // Supprimer l'utilisateur
            $this->userRepository->delete($id);
            $this->setMessage('success', 'Utilisateur supprimé avec succès.');
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }

        wp_redirect(admin_url('admin.php?page=rapha-users'));
        exit;
    }

    public function handlePost(): void
    {
        if (!isset($_POST['rapha_user_nonce']) || !wp_verify_nonce($_POST['rapha_user_nonce'], 'rapha_user_action')) {
            return;
        }

        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'add_user') {
                $this->handleAddUser();
            } elseif ($action === 'edit_user') {
                $this->handleEditUser();
            }
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }
    }

    private function handleAddUser(): void
    {
        $data = new UserData();
        $data->email = $_POST['email'] ?? '';
        $data->displayName = $_POST['display_name'] ?? '';
        $data->firstName = $_POST['first_name'] ?? '';
        $data->lastName = $_POST['last_name'] ?? '';
        $data->type = $_POST['type'] ?? 'reader';
        $data->wpRoles = ['subscriber']; // Rôle WordPress par défaut
        $data->roles = $_POST['roles'] ?? [];
        $data->activate = true;

        $errors = $data->validate();
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }

        $this->createUser->execute($data);
        $this->setMessage('success', 'Utilisateur créé avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-users'));
        exit;
    }

    private function handleEditUser(): void
    {
        $id = (int)($_POST['user_id'] ?? 0);
        if (!$id) {
            throw new Exception('ID de l\'utilisateur manquant.');
        }

        $data = new UserData();
        $data->email = $_POST['email'] ?? '';
        $data->displayName = $_POST['display_name'] ?? '';
        $data->firstName = $_POST['first_name'] ?? '';
        $data->lastName = $_POST['last_name'] ?? '';
        $data->type = $_POST['type'] ?? 'reader';
        $data->roles = $_POST['roles'] ?? [];

        // Mettre à jour l'utilisateur WordPress
        $user = $this->userRepository->findById($id);
        if ($user) {
            $wpUserId = $user->getWpUserId();
            wp_update_user([
                'ID' => $wpUserId,
                'user_email' => $data->email,
                'display_name' => $data->displayName,
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
            ]);
        }

        // Mettre à jour l'utilisateur RAPHA
        $user->setDisplayName($data->displayName);
        // Les rôles sont gérés via la méthode update du User
        $this->userRepository->save($user);

        $this->setMessage('success', 'Utilisateur mis à jour avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-users'));
        exit;
    }

    private function setMessage(string $type, string $message): void
    {
        set_transient('rapha_admin_message_user', [
            'type' => $type,
            'message' => $message
        ], 30);
    }

    private function showMessages(): void
    {
        $message = get_transient('rapha_admin_message_user');
        if ($message) {
            $class = $message['type'] === 'success' ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($message['message']) . '</p></div>';
            delete_transient('rapha_admin_message_user');
        }
    }
}