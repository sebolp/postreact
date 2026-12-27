document.addEventListener('DOMContentLoaded', function()
{
	const input = document.getElementById('pr-upload-input');
	const status = document.getElementById('pr-upload-status');
	let current = null;
	let busy = false;

	if (!input || !status)
	{
		return;
	}

	function showStatus(className, message)
	{
		status.className = className;
		status.textContent = message;
		status.hidden = false;
	}

	document.querySelectorAll('.pr-upload').forEach(function(button)
	{
		button.addEventListener('click', function()
		{
			if (!busy)
			{
				current = button;
				input.value = '';
				input.click();
			}
		});
	});

	input.addEventListener('change', async function()
	{
		if (!input.files.length || !current)
		{
			return;
		}

		const button = current;
		const id = button.dataset.iconId;
		const body = new FormData();
		body.append('pr_icon', input.files[0]);

		busy = true;
		showStatus('successbox', status.dataset.loading);

		try
		{
			const response = await fetch(button.dataset.url,
			{
				method: 'POST',
				body: body,
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			});
			const data = await response.json();

			if (!data.success)
			{
				showStatus('errorbox', data.message || status.dataset.failed);
				return;
			}

			document.getElementById('icon_url_' + id).value = data.filename;
			document.getElementById('icon_width_' + id).value = data.icon_width;
			document.getElementById('icon_height_' + id).value = data.icon_height;

			const image = button.querySelector('img');
			image.src = '../' + data.icon_url + '?v=' + Date.now();
			button.replaceWith(image);

			showStatus('successbox', status.dataset.done);
		}
		catch (error)
		{
			showStatus('errorbox', status.dataset.failed);
		}
		finally
		{
			busy = false;
		}
	});
});
