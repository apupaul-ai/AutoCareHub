<?php
/** Manage the service types (the dropdown lists of service records and reminders). */
class AdminTypeController extends AdminBaseController
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->adminView('admin/types/index', ['title' => 'Service Types', 'types' => (new ServiceType())->allWithUsage(), 'old' => [], 'errors' => []]);
    }

    public function store(): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        [$name, $forReminder, $error] = $this->readInput();
        $types = new ServiceType();
        if (!$error) {
            try {
                $id = $types->create($name, $forReminder);
                $this->audit($adminId, 'type_created', null, $name, 'id ' . $id);
                Session::flash('success', 'Service type "' . $name . '" added.');
                $this->redirect('/admin/service-types');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) { throw $e; }
                $error = 'A service type with this name already exists.';
            }
        }
        http_response_code(422);
        $this->adminView('admin/types/index', ['title' => 'Service Types', 'types' => $types->allWithUsage(), 'old' => ['name' => $name, 'for_reminder' => $forReminder], 'errors' => ['name' => $error]]);
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();
        $type = $this->type($id);
        $this->adminView('admin/types/edit', ['title' => 'Edit Service Type', 'type' => $type, 'old' => [], 'errors' => []]);
    }

    public function update(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $type = $this->type($id);
        [$name, $forReminder, $error] = $this->readInput();
        if (!$error) {
            try {
                (new ServiceType())->update($id, $name, $forReminder);
                $this->audit($adminId, 'type_updated', null, $name, 'id ' . $id . ' (was "' . $type['name'] . '")');
                Session::flash('success', 'Service type updated.');
                $this->redirect('/admin/service-types');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) { throw $e; }
                $error = 'A service type with this name already exists.';
            }
        }
        http_response_code(422);
        $this->adminView('admin/types/edit', ['title' => 'Edit Service Type', 'type' => $type, 'old' => ['name' => $name, 'for_reminder' => $forReminder], 'errors' => ['name' => $error]]);
    }

    public function delete(int $id): void
    {
        $adminId = $this->requireAdmin();
        $this->verifyCsrf();
        $type = $this->type($id);
        $types = new ServiceType();
        if ($types->usageCount($id) > 0) {
            Session::flash('error', '"' . $type['name'] . '" is used by service records or reminders and cannot be deleted.');
            $this->redirect('/admin/service-types');
        }
        $types->delete($id);
        $this->audit($adminId, 'type_deleted', null, $type['name'], 'id ' . $id);
        Session::flash('success', 'Service type "' . $type['name'] . '" deleted.');
        $this->redirect('/admin/service-types');
    }

    private function type(int $id): array
    {
        $type = (new ServiceType())->find($id);
        if (!$type) {
            $this->abort(404, 'Service type not found.');
        }
        return $type;
    }

    /** @return array [name, forReminder, errorMessage|null] */
    private function readInput(): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
        $forReminder = isset($_POST['for_reminder']);
        $error = null;
        if ($name === '')             { $error = 'Please enter a name.'; }
        elseif (str_len($name) > 60)  { $error = 'The name can be at most 60 characters.'; }
        return [$name, $forReminder, $error];
    }
}
