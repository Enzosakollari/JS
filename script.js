const inputBox = document.getElementById("input-box");
const listContainer = document.getElementById("list-container");
const API_URL = "api.php";

//dergojme nje request tek api.php dhe kthejm nje json 
async function apiRequest(action, data) {
  if (!data) {
    data = {};
  }

  const params = new URLSearchParams();
  params.append("action", action);

  for (const key in data) {
    if (Object.prototype.hasOwnProperty.call(data, key)) {
      params.append(key, data[key]);
    }
  }

  let response;
  //me try catch shohim requestin 
  try {
    response = await fetch(API_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: params.toString(),
    });
  } catch (error) {
    if (window.location.protocol === "file:") {
      throw new Error("Open this app via Apache (http://localhost/js/), not file://.");
    }

    throw new Error("Network error while contacting api.php.");
  }

  const rawBody = await response.text();
  let result = null;

  try {
    result = rawBody ? JSON.parse(rawBody) : {};
  } catch (error) {
    throw new Error("Server returned invalid response. Check PHP errors / DB config.");
  }

  if (!response.ok || !result.success) {
    throw new Error(result.message || `Request failed (${response.status})`);
  }

  return result;
}

// ndertojme nje element dom nga todo object qe na kthen backend i qe kemi --shih api.php
function createTodoElement(todo) {
  const li = document.createElement("li");
  li.textContent = todo.task;
  li.dataset.id = String(todo.id);

  if (Number(todo.is_completed) === 1) {
    li.classList.add("checked");
  }

  const span = document.createElement("span");
  span.innerHTML = "\u00d7";
  li.appendChild(span);

  return li;
}

function renderTodos(todos) {
  listContainer.innerHTML = "";
  todos.forEach((todo) => {
    listContainer.appendChild(createTodoElement(todo));
  });
}

//i ben load taskeve qe kemi dhe i ben render ne frontend tek html file qe kemi 

async function loadTodos() {
  try {
    const result = await apiRequest("list");
    renderTodos(result.todos || []);
  } catch (error) {
    alert(error.message);
  }
}

//bejme validimin dhe shtojm nje task per ne backend

async function addTask() {
  const taskText = inputBox.value.trim();

  if (taskText === "") {
    alert("Please create a task!");
    return;
  }

  try {
    const result = await apiRequest("add", { task: taskText });
    listContainer.prepend(createTodoElement(result.todo));
    inputBox.value = "";
  } catch (error) {
    alert(error.message);
  }
}

//shohim inputet per sa u perket  butonave apo spanit qe e heqim 
listContainer.addEventListener("click", async function (e) {
  if (e.target.tagName === "LI") {
    const li = e.target;
    const id = Number(li.dataset.id);
    const newStatus = li.classList.contains("checked") ? 0 : 1;

    try {
      await apiRequest("toggle", { id, is_completed: newStatus });
      li.classList.toggle("checked");
    } catch (error) {
      alert(error.message);
    }
  } else if (e.target.tagName === "SPAN") {
    const li = e.target.parentElement;
    const id = Number(li.dataset.id);

    try {
      await apiRequest("delete", { id });
      li.remove();
    } catch (error) {
      alert(error.message);
    }
  }
});

//i bejm submit taskeve kur japim enter 
inputBox.addEventListener("keydown", function (e) {
  if (e.key === "Enter") {
    addTask();
  }
});

function showTask() {
  loadTodos();
}

showTask();
