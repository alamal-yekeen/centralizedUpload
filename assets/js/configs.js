$(function () {
  const SAMPLE = {
    table: "Users",
    columns: [
      { column: "UserId",   caption: "User Id",     dataType: "int",           validations: "required|integer|minlen:2|maxlen:20", nullable: false },
      { column: "UserName", caption: "User Name",   dataType: "varchar(255)",  validations: "required|minlen:2|maxlen:255",        nullable: false },
      { column: "Email",    caption: "Email Address",dataType: "varchar(255)", validations: "required|email|unique:Users:Email|distinct", nullable: false }
    ]
  };

  function loadGrid() {
    $.getJSON("api/configs_admin_list.php", function (res) {
      if (!res.success) return Swal.fire("Error", res.message, "error");
      const tbody = $("#cfgGrid tbody").empty();
      res.data.forEach(r => {
        const status = Number(r.status) === 1 ? "Active" : "Inactive";
        tbody.append(`
        <tr>
            <td>${r.id}</td>
            <td>${escapeHtml(r.title)}</td>
            <td>${escapeHtml(r.name)}</td>
            <td>${status}</td>
            <td>
            <button class="btnEdit" data-id="${r.id}">Edit</button>
            <button class="btnDelete" data-id="${r.id}" data-title="${escapeHtml(r.title)}">Delete</button>
            </td>
        </tr>`);
      });
      // stash full data for edit
      $("#cfgGrid").data("rows", res.data);
    });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function openModal(row) {
    $("#modalTitle").text(row ? "Edit Configuration" : "New Configuration");
    $("#cfgId").val(row ? row.id : "");
    $("#cfgTitle").val(row ? row.title : "");
    $("#cfgName").val(row ? row.name : "");
    $("#cfgStatus").val(row ? row.status : 1);
    $("#cfgJson").val(row ? row.config : JSON.stringify(SAMPLE, null, 2));
    $("#modal").prop("hidden", false);
  }

  function closeModal() { $("#modal").prop("hidden", true); }

  $("#btnNew").on("click", () => openModal(null));
  $("#btnCancel").on("click", closeModal);

  $("#btnLoadSample").on("click", () => {
    $("#cfgJson").val(JSON.stringify(SAMPLE, null, 2));
  });

  $("#btnValidateJson").on("click", () => {
    $.post("api/config_save.php", { dryRun: 1, config: $("#cfgJson").val() }, null, "json")
      .done(res => Swal.fire(res.success ? "Valid" : "Invalid",
                             res.message || "OK",
                             res.success ? "success" : "error"))
      .fail(xhr => Swal.fire("Invalid", xhr.responseJSON?.message || "Bad request", "error"));
  });

  $("#btnSave").on("click", () => {
    const payload = {
      id:     $("#cfgId").val(),
      title:  $("#cfgTitle").val().trim(),
      name:   $("#cfgName").val().trim(),
      status: $("#cfgStatus").val(),
      config: $("#cfgJson").val()
    };
    if (!payload.title || !payload.name) {
      return Swal.fire("Missing fields", "Title and Name are required.", "warning");
    }
    $.post("api/config_save.php", payload, null, "json")
      .done(res => {
        if (!res.success) return Swal.fire("Error", res.message, "error");
        Swal.fire("Saved", res.message, "success").then(() => {
          closeModal();
          loadGrid();
        });
      })
      .fail(xhr => Swal.fire("Error", xhr.responseJSON?.message || "Save failed", "error"));
  });

  $("#cfgGrid").on("click", ".btnEdit", function () {
    const id = $(this).data("id");
    const row = ($("#cfgGrid").data("rows") || []).find(r => Number(r.id) === Number(id));
    openModal(row);
  });

  $("#cfgGrid").on("click", ".btnDelete", function () {
    const id = $(this).data("id");
    const title = $(this).data("title");

    Swal.fire({
        title: "Delete configuration?",
        html: `This will permanently delete <b>${escapeHtml(title)}</b>.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Delete",
        confirmButtonColor: "#d33"
    }).then(result => {
        if (!result.isConfirmed) return;
        $.post("api/config_delete.php", { id }, null, "json")
        .done(res => {
            if (!res.success) return Swal.fire("Error", res.message, "error");
            Swal.fire("Deleted", res.message, "success").then(() => loadGrid());
        })
        .fail(xhr => Swal.fire("Error", xhr.responseJSON?.message || "Delete failed", "error"));
    });
    });

  loadGrid();
});